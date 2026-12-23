const root = document.getElementById('research-os-network');
const dataNode = document.getElementById('td-garden-graph');
if (root && dataNode) {
  let graph = { nodes: [], edges: [] };
  try { graph = JSON.parse(dataNode.textContent); } catch (_) { graph = { nodes: [], edges: [] }; }
  const fallback = root.querySelector('.research-os-network__fallback');
  const dialog = root.querySelector('#research-os-dialog');
  let previousFocus = null;
  const open = (kind, data, source, target) => {
    previousFocus = document.activeElement;
    dialog.querySelector('[data-type]').textContent = kind === 'edge' ? (data.type === 'membership' ? 'ARE.NA CURATION' : 'APPROVED TYPED RELATIONSHIP') : String(data.type || 'Research record').toUpperCase();
    dialog.querySelector('[data-title]').textContent = data.title || data.label || data.predicate || 'Connection';
    dialog.querySelector('[data-description]').textContent = data.description || (data.type === 'membership' ? 'This records Are.na curation and does not assert a research relationship.' : '');
    dialog.querySelector('[data-connection]').textContent = kind === 'edge' ? `${source} → ${data.label || data.predicate || data.type} → ${target}` : '';
    const link = dialog.querySelector('[data-href]');
    if (kind === 'node' && data.href) { link.href = data.href; link.hidden = false; }
    else { link.removeAttribute('href'); link.hidden = true; }
    dialog.hidden = false;
    dialog.querySelector('[data-close]:not(.research-os-dialog__backdrop)').focus();
  };
  const close = () => { dialog.hidden = true; if (previousFocus) previousFocus.focus(); };
  dialog.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', close));
  dialog.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
  if (!graph.nodes?.length) { fallback.hidden = false; }
  else {
    import('https://cdn.jsdelivr.net/npm/three@0.180.0/+esm').then(async THREE => {
      const { OrbitControls } = await import('https://cdn.jsdelivr.net/npm/three@0.180.0/examples/jsm/controls/OrbitControls.js/+esm');
      const scene = new THREE.Scene();
      const camera = new THREE.PerspectiveCamera(55, root.clientWidth / root.clientHeight, .1, 3000);
      camera.position.z = 520;
      const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
      root.prepend(renderer.domElement);
      const controls = new OrbitControls(camera, renderer.domElement); controls.enableDamping = true; controls.minDistance = 100; controls.maxDistance = 1300;
      const nodes = graph.nodes.map((data, index) => {
        const mesh = new THREE.Mesh(new THREE.SphereGeometry(data.type === 'paper' ? 10 : 7, 20, 16), new THREE.MeshBasicMaterial({ color: data.type === 'paper' ? 0x181818 : 0x777777 }));
        const angle = index * Math.PI * (3 - Math.sqrt(5)); const radius = 70 + index * 5;
        mesh.position.set(Number(data.x) || Math.cos(angle) * radius, Number(data.y) || Math.sin(angle) * radius * .65, Number(data.z) || (index % 7 - 3) * 24);
        mesh.userData = { data }; scene.add(mesh); return mesh;
      });
      const byId = new Map(nodes.map(node => [String(node.userData.data.id), node]));
      const edges = graph.edges.map(data => { const source = byId.get(String(data.source)), target = byId.get(String(data.target)); if (!source || !target) return null;
        const geometry = new THREE.BufferGeometry().setFromPoints([source.position, target.position]);
        const material = data.type === 'membership' ? new THREE.LineDashedMaterial({ color: 0x999999, transparent: true, opacity: .75, dashSize: 5, gapSize: 4 }) : new THREE.LineBasicMaterial({ color: 0x333333, transparent: true, opacity: .75 });
        const line = new THREE.Line(geometry, material); if (data.type === 'membership') line.computeLineDistances();
        line.userData = { data, source, target }; scene.add(line); return line;
      }).filter(Boolean);
      const resize = () => { const width = root.clientWidth, height = root.clientHeight; camera.aspect = width / Math.max(height, 1); camera.updateProjectionMatrix(); renderer.setSize(width, height); };
      new ResizeObserver(resize).observe(root); resize();
      const ray = new THREE.Raycaster(), pointer = new THREE.Vector2(), plane = new THREE.Plane(), hit = new THREE.Vector3(); ray.params.Line.threshold = 5;
      let dragged = null, moved = false;
      const pick = (event, objects) => { const rect = renderer.domElement.getBoundingClientRect(); pointer.set((event.clientX - rect.left) / rect.width * 2 - 1, -((event.clientY - rect.top) / rect.height) * 2 + 1); ray.setFromCamera(pointer, camera); return ray.intersectObjects(objects)[0]; };
      renderer.domElement.addEventListener('pointerdown', event => { const match = pick(event, nodes); moved = false; if (match) { dragged = match.object; controls.enabled = false; plane.setFromNormalAndCoplanarPoint(camera.getWorldDirection(new THREE.Vector3()), dragged.position); renderer.domElement.setPointerCapture(event.pointerId); } });
      renderer.domElement.addEventListener('pointermove', event => {
        if (dragged) {
          if (ray.ray.intersectPlane(plane, hit)) { if (hit.distanceTo(dragged.position) > 1) moved = true; dragged.position.copy(hit); edges.forEach(edge => edge.geometry.setFromPoints([edge.userData.source.position, edge.userData.target.position])); }
          return;
        }
        const hovered = pick(event, nodes)?.object || null;
        nodes.forEach(node => { node.material.opacity = hovered && node !== hovered ? .22 : 1; node.material.transparent = Boolean(hovered && node !== hovered); });
        edges.forEach(edge => { const connected = !hovered || edge.userData.source === hovered || edge.userData.target === hovered; edge.material.opacity = connected ? .75 : .08; });
        renderer.domElement.style.cursor = hovered ? 'pointer' : 'grab';
      });
      renderer.domElement.addEventListener('pointerup', event => { if (dragged) { if (!moved) open('node', dragged.userData.data); dragged = null; controls.enabled = true; renderer.domElement.releasePointerCapture(event.pointerId); return; } const node = pick(event, nodes); if (node) open('node', node.object.userData.data); else { const edge = pick(event, edges); if (edge) open('edge', edge.object.userData.data, edge.object.userData.source.userData.data.title, edge.object.userData.target.userData.data.title); } });
      (function animate() { requestAnimationFrame(animate); controls.update(); renderer.render(scene, camera); })();
    }).catch(() => { fallback.hidden = false; fallback.textContent = 'The interactive graph could not load. Browse the cached literature and topic indexes above.'; });
  }
}

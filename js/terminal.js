jQuery(document).ready(function ($) {
  const $index = $(".database-container");
  if ($index.length) {
    const $rows = $index.find(".terminal-entry-row");
    const $search = $index.find(".terminal-search");
    const $media = $index.find("#media-filter");
    const $interest = $index.find("#interest-filter");
    const $results = $index.find(".terminal-results");
    const $clear = $index.find(".terminal-clear");
    const $empty = $index.find(".terminal-empty");
    const $tbody = $index.find(".terminal-table tbody");
    const params = new URLSearchParams(window.location.search);
    const state = {
      query: params.get("q") || "",
      media: params.get("media") || "",
      interest: params.get("interest") || "",
      sort: Number(params.get("sort") || 3),
      order: params.get("order") === "asc" ? "asc" : "desc",
    };
    const collator = new Intl.Collator(undefined, {
      numeric: true,
      sensitivity: "base",
    });

    $search.val(state.query);
    $media.val(state.media);
    $interest.val(state.interest);

    function syncUrl() {
      const next = new URLSearchParams(window.location.search);
      ["q", "media", "interest", "sort", "order"].forEach((key) => next.delete(key));
      if (state.query) next.set("q", state.query);
      if (state.media) next.set("media", state.media);
      if (state.interest) next.set("interest", state.interest);
      if (state.sort !== 3) next.set("sort", state.sort);
      if (state.order !== "desc") next.set("order", state.order);
      const query = next.toString();
      history.replaceState(null, "", `${location.pathname}${query ? `?${query}` : ""}${location.hash}`);
    }

    function sortRows() {
      const rows = $rows.toArray().sort((a, b) => {
        const aText = $(a).children("td").eq(state.sort).text().trim();
        const bText = $(b).children("td").eq(state.sort).text().trim();
        const comparison = collator.compare(aText, bText);
        return state.order === "asc" ? comparison : -comparison;
      });
      $tbody.prepend(rows);
      $index.find(".terminal-sort").each(function () {
        const active = Number($(this).data("column")) === state.sort;
        const direction = active ? (state.order === "asc" ? "ascending" : "descending") : "none";
        $(this).attr("aria-sort", direction);
        $(this).find(".sort-indicator").text(active ? (state.order === "asc" ? "↑" : "↓") : "↕");
      });
    }

    function applyView() {
      const query = state.query.trim().toLocaleLowerCase();
      let visible = 0;
      $rows.each(function () {
        const $row = $(this);
        const tags = String($row.attr("data-tags") || "").split(/\s+/).filter(Boolean);
        const matches = (!query || $row.text().toLocaleLowerCase().includes(query)) &&
          (!state.media || $row.attr("data-category") === state.media) &&
          (!state.interest || tags.includes(state.interest));
        $row.prop("hidden", !matches).toggle(matches);
        if (matches) visible += 1;
      });
      $results.text(`${visible} of ${$rows.length} ${$rows.length === 1 ? "entry" : "entries"}`);
      $empty.prop("hidden", visible !== 0).toggle(visible === 0);
      $clear.prop("hidden", !(state.query || state.media || state.interest));
      sortRows();
      syncUrl();
    }

    $search.on("input", function () { state.query = $(this).val(); applyView(); });
    $media.on("change", function () { state.media = $(this).val(); applyView(); });
    $interest.on("change", function () { state.interest = $(this).val(); applyView(); });
    $clear.on("click", function () {
      state.query = ""; state.media = ""; state.interest = "";
      $search.val(""); $media.val(""); $interest.val("");
      $search.trigger("focus"); applyView();
    });
    $index.find(".terminal-sort button").on("click", function () {
      const column = Number($(this).closest("th").data("column"));
      if (state.sort === column) state.order = state.order === "asc" ? "desc" : "asc";
      else { state.sort = column; state.order = "asc"; }
      applyView();
    });
    applyView();
  }

  // Simplified image hover functionality - always position next to mouse
  $(".terminal-table tr.has-image").on({
    mouseenter: function (e) {
      const imageUrl = $(this).data("image");

      if (imageUrl) {
        // Set the image source
        $("#preview-image").attr("src", imageUrl);

        // Get mouse position relative to the document
        const mouseX = e.pageX;
        const mouseY = e.pageY;

        // Show and position the modal next to cursor
        $(".image-modal")
          .css({
            top: mouseY + "px",
            left: mouseX + 20 + "px", // 20px offset to the right of cursor
          })
          .addClass("visible");
      }
    },
    mouseleave: function () {
      $(".image-modal").removeClass("visible");
    },
    mousemove: function (e) {
      // Always update position on mouse move
      if ($(".image-modal").hasClass("visible")) {
        // Get mouse position relative to the document
        const mouseX = e.pageX;
        const mouseY = e.pageY;

        // Update position to follow cursor
        $(".image-modal").css({
          top: mouseY + "px",
          left: mouseX + 20 + "px", // 20px offset to the right of cursor
        });
      }
    },
  });

  // Additional hover functionality
  $(".terminal-table tr.has-image").on({
    mouseenter: function (e) {
      var imageUrl = $(this).data("image");
      if (imageUrl) {
        $("<div class='hover-image'><img src='" + imageUrl + "'></div>")
          .css({
            position: "absolute",
            top: e.pageY + 20,
            left: e.pageX + 20,
            zIndex: 1000,
          })
          .appendTo("body");
      }
    },
    mouseleave: function () {
      $(".hover-image").remove();
    },
    mousemove: function (e) {
      $(".hover-image").css({
        top: e.pageY + 20,
        left: e.pageX + 20,
      });
    },
  });

  // Name animation for landing page
  if (
    document.getElementById("first-name") &&
    document.getElementById("last-name")
  ) {
    animateName("first-name", "Christopher");
    animateName("last-name", "Bamborough");
  }

  function animateName(elementId, name) {
    const nameElement = document.getElementById(elementId);

    // Clear the content first
    nameElement.textContent = "";

    // Create a span for each character
    name.split("").forEach((char) => {
      const span = document.createElement("span");
      span.className = "pixel-char";
      span.textContent = "_"; // Placeholder character
      nameElement.appendChild(span);
    });

    // Animation logic
    const spans = nameElement.querySelectorAll(".pixel-char");
    const chars =
      "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789@#$%^&*()_+-=[]{}|;:,./<>?";

    spans.forEach((span, index) => {
      const originalChar = name[index];

      let iterations = 0;
      const maxIterations = 10 + Math.floor(Math.random() * 10);

      // Stagger the start of each character's animation
      setTimeout(() => {
        const interval = setInterval(() => {
          span.textContent = chars[Math.floor(Math.random() * chars.length)];
          iterations++;

          if (iterations >= maxIterations) {
            clearInterval(interval);
            span.textContent = originalChar;
            span.classList.add("revealed");
          }
        }, 50);
      }, index * 100);
    });
  }

  $(".ascii-title").on("click", function () {
    $(".studio-category-link").removeClass("active");
  });
});

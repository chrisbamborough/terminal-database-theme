# Research Garden

## Runtime boundary

The hosted WordPress site is self-contained. Page requests read only the
WordPress database. They do not require a running Research_OS command, a local
SQLite connection, or a browser request to Are.na.

Are.na and the local research database contain different information, so the
garden maintains two source snapshots:

1. WordPress reads Are.na v3 server-side for public summaries, the Papers
   collection, topic channels, membership, and ordering.
2. WordPress imports an explicitly approved public graph for entities and typed
   relationships that exist only in the local research database.

Are.na membership produces dashed `membership` edges. It is curation and must
never be presented as a factual research relationship. Only imported approved
graph data produces solid `relationship` edges.

## Are.na cache

Configure the root channel and optional Papers child channel under
**Appearance → Research Garden**. If the Papers field is blank, the importer
uses the root child channel titled `Papers`. Every other child channel is a
topic. A paper is included when the same block is present in Papers; topic
membership is derived from that block's presence and position in a topic
channel.

Refreshes use `https://api.are.na/v3/channels/{id}/contents`, pagination, manual
position order, bounded requests, and an optional server-side bearer token. A
complete normalized result is hashed before it replaces the cache. Unchanged
results reuse existing WordPress posts and stable slugs. A request or validation
failure records a sanitized error code and retains the last successful cache.

The public page reads the `td_garden_arena_snapshot` option and the generated
`literature_note` and `research_topic` posts. Source IDs and content hashes are
post metadata used for idempotent updates.

## Approved public graph envelope

Import through the protected administrator upload or an authenticated `PUT` to:

```text
/wp-json/terminal-database/v1/research-garden/graph
```

The authenticated WordPress account must have `manage_options`. Application
Passwords are suitable for remote delivery. The JSON envelope is:

```json
{
  "schema_version": 1,
  "source_export_id": "stable-export-identity",
  "exported_at": "2026-12-23T00:00:00Z",
  "approval_state": "approved",
  "nodes": [
    {
      "id": "public-paper-key",
      "arena_block_id": "123456",
      "type": "paper",
      "title": "Approved public title",
      "description": "Approved public description"
    },
    {
      "id": "public-concept-key",
      "type": "concept",
      "title": "Approved concept",
      "description": "Approved public description"
    }
  ],
  "edges": [
    {
      "id": "public-relationship-key",
      "source": "public-paper-key",
      "target": "public-concept-key",
      "predicate": "discusses",
      "description": "Approved typed research relationship"
    }
  ],
  "payload_hash": "sha256-of-the-envelope-without-payload_hash"
}
```

`payload_hash` is the lowercase SHA-256 digest of UTF-8 JSON after recursively
sorting object keys, preserving array order, omitting `payload_hash`, and using
unescaped Unicode and slashes. The entire envelope is rejected when the schema,
approval state, hash, node identity, or edge references are invalid. A rejected
import leaves the last approved graph active.

`arena_block_id` merges a public database paper node with its Are.na paper node.
Other approved entities remain independent nodes. The import must exclude
private annotations, evidence excerpts, prompts, credentials, rejected content,
and unapproved relationships.

## Presentation

The theme renders one network beneath `studio-header.php`. Dragging a node moves
it and its edges; dragging open space orbits; scrolling zooms. Selecting a node
or edge opens an accessible information dialog. Literature and topic archives,
detail pages, reciprocal links, and the empty-state fallback remain usable when
Three.js or Are.na is unavailable.

## Deployment

Deploy the complete theme directory. Do not deploy or activate the historical
`research-os-garden` plugin alongside the theme because it registers overlapping
post types, routes, storage, and the same shortcode. WordPress database content,
Are.na tokens, and Application Passwords are environment state and never belong
in Git or Cyberduck theme uploads.

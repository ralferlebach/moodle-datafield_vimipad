Architecture
============

A field of the Database activity whose value is a map.

| Actor | Does | Decided by |
|---|---|---|
| Participant | draws a map in an entry, looks at entries, searches | rights and settings of the Database activity |
| Teacher | adds the field, chooses the diagram form, says whether it is required, imports entries | the same |
| Moodle | entries, approval, templates, presets, backup, privacy | core |

| Part | Where | Task |
|---|---|---|
| Field | `field.class.php` | settings, checking, storing, searching, showing |
| Settings | `templates/vimipad.mustache` | the form for the field |
| Scripts | `amd/src/field.js` | mount the editor of mod_vimipad on a hidden field, or a map to look at |

The map is JSON in the table `data_content`. A value is stored only if `\mod_vimipad\api\value` accepts it for
the diagram form of the field. The diagram form cannot be changed while there are maps.

The search looks for text in labels and descriptions, not in the technical parts of the JSON. The database picks the maps that can
contain a term, and PHP decides. This takes about a second for 10 000 entries, and grows with their number.

Interfaces to the outside
-------------------------

| Interface | Direction | Description |
|---|---|---|
| Field type of mod_data | in | the methods that `data_field_base` defines, for pages, web services, import, export and presets |
| `\mod_vimipad\api`, `\mod_vimipad\profile`, `mod_vimipad/editor_lazy` | out | checking and drawing maps, see https://github.com/ralferlebach/moodle-mod_vimipad/blob/main/docs/design/public-api.md |

The field has no web services and no pages of its own, and opens no connections to other servers.

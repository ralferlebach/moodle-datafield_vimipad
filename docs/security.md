Security
========

The assurance case of the field. What it takes from the activity is described in https://github.com/ralferlebach/moodle-mod_vimipad/blob/main/docs/security.md

What users can expect
---------------------

1. Entries are shown to those who may see them by the rules of the Database activity: approval, groups, required entries.
   The field adds nothing to these rules and takes nothing away, also in the search.
2. What a map contains is shown as text.
3. A refused map leaves the whole entry as it was.

What users cannot expect
------------------------

* The import of entries from a file writes line by line and cannot be undone. That is how the Database activity does it.
  Lines whose map cannot be used are named.
* The simple search above the entries belongs to the Database activity and looks at the stored JSON.

Likely threats, and what stands against them
--------------------------------------------

| Threat | Countermeasure | Where | Tests |
|---|---|---|---|
| Script in a map | escaped values, the editor draws text | `field.class.php` | `entry_access_test`, story S6 |
| A map that breaks the editor for others | every value is checked before it is stored, on every way in | `field_validation()`, `update_content()`, `update_content_import()` | `required_test`, `entry_access_test` |
| SQL injection through the search | bound values | `generate_sql()` | `search_contract_test` |
| Finding entries one may not see | the search is a part of the query of the Database activity, which checks that | the same | `search_contract_test`, `entry_access_test` |
| Changing the entry of somebody else | Moodle checks it before the field is asked | mod_data | `entry_access_test`, story S6 |

Untrusted are values from forms, web services, files, presets and backups. The field uses no cryptography and stores no personal data
of its own: entries belong to the Database activity. How all this is checked is in CONTRIBUTING.md.

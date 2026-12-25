# Database Schema and Migrations

All tables use the active WordPress table prefix plus `psy_`, InnoDB-compatible definitions via `dbDelta()`, UTF-8 collation from WordPress, explicit indexes on ownership/status/lookup columns, and a version option. No foreign-key constraints are declared (standard WordPress practice; integrity is enforced in repositories and services).

Schema versions:

- `psy_db_version` → `1.0.0` (assessments plugin, includes shared tables)
- `psy_couples_db_version` → `1.0.0` (couples plugin)

Activation runs `PSY_Install::install()`, `PSY_Couples_Install::install()`, and capability installation. `maybe_upgrade()` runs on `plugins_loaded` and re-runs `dbDelta()` when the stored version is behind. For future schema changes, add a versioned migration method and update the constants rather than editing old migrations.

## 1. `wp_psy_assessments`

Editable assessment master record.

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | |
| `slug` | VARCHAR(100) UNIQUE | public identifier |
| `title` | VARCHAR(255) | |
| `description` | LONGTEXT | sanitized HTML (wp_kses_post) |
| `category_id` | BIGINT UNSIGNED, indexed | term ID in internal taxonomy `psy_assessment_cat` |
| `status` | VARCHAR(20), indexed | `draft` / `published` |
| `is_demo` | TINYINT(1) | sample content marker |
| `estimated_minutes` | SMALLINT UNSIGNED | |
| `version` | INT UNSIGNED | latest published version number |
| `settings` | LONGTEXT (JSON) | scoring, bands, dimensions, dimension bands, report, couples, approval fields |
| `created_by`, `created_at`, `updated_at` | | |

## 2. `wp_psy_assessment_versions`

Immutable snapshots; one `published` row at a time per assessment (older rows become `archived`). Unique `(assessment_id, version)`, index `(assessment_id, status)`.

`snapshot` JSON shape:

```json
{
  "assessment": { "id": 1, "slug": "...", "title": "...", "description": "...", "category_id": 0, "estimated_minutes": 10, "is_demo": 1, "settings": { } },
  "questions": [ { "id": 1, "type": "likert", "prompt": "...", "dimension": "awareness", "weight": 1, "reverse_scored": 0, "required": 1, "options": [ { "id": 1, "label": "...", "score": 1 } ] } ]
}
```

Sessions reference `version_id`; loading a session's definition never reads the editable working copy.

## 3. `wp_psy_questions` / `wp_psy_options`

- `questions`: `assessment_id`, `question_key` (unique per assessment), `type` (`single_choice`, `likert`, `short_text`, `long_text`), `prompt`, `help_text`, `required`, `reverse_scored`, `dimension`, `weight DECIMAL(8,3)`, `sort_order`, `config` JSON, timestamps. Indexes: `(assessment_id, question_key)` unique, `(assessment_id, sort_order)`.
- `options`: `question_id`, `option_key` (unique per question), `label`, `value`, `score DECIMAL(10,3)`, `sort_order`. Index `(question_id, sort_order)`.

Saving the builder replaces the working questions/options; historical sessions keep their snapshot IDs.

## 4. `wp_psy_sessions`

| Column | Notes |
|---|---|
| `uuid` CHAR(36) UNIQUE | public session handle |
| `assessment_id`, `version_id`, `user_id` | ownership/version pin |
| `context` | `self` or `partner` |
| `couple_id` | 0 unless partner session |
| `status` | `in_progress` / `completed` (extensible) |
| `current_index` | zero-based current question |
| `started_at`, `updated_at`, `completed_at` | site timezone |
| `ip_hash`, `user_agent_hash` | HMAC-SHA256 with WordPress salt |

Indexes: `(user_id, status)`, `(assessment_id)`, `(couple_id)`.

## 5. `wp_psy_responses`

`session_id`, `question_id`, `option_id` (nullable), `answer_text` (encrypted envelope `enc:v1:...` for text answers), `score` (raw option score, nullable), `answered_at`. Unique `(session_id, question_id)` supports upsert via `$wpdb->replace`.

## 6. `wp_psy_results`

`uuid` UNIQUE, `session_id` UNIQUE, `user_id`, `assessment_id`, `version_id`, `total_score`, `max_score`, `min_score`, `normalized_score DECIMAL(5,2)`, `band_key`, `dimension_scores` JSON, `report_data` JSON (frozen report), `created_at`. Indexes: `(user_id, assessment_id)`, `(created_at)`.

## 7. `wp_psy_audit_log`

`actor_id`, `action`, `object_type`, `object_id`, `meta` JSON (safe scalars only), `ip_hash`, `created_at`. Indexes on actor, action, object reference and date. Never stores answers, report bodies, tokens or email bodies.

## 8. `wp_psy_consents`

`user_id`, `purpose` (`terms_and_privacy`, `couples_share_report`, …), `context_id` (invitation ID for couples), `policy_version`, `granted` 0/1, `granted_at`, `revoked_at`, `ip_hash`, `meta` JSON. Index `(user_id, purpose, context_id)` and `(context_id)`. "Current" consent = latest row by ID for a user/purpose/context.

## 9. `wp_psy_notifications`

`user_id`, `type`, `title`, `message`, `url`, `read_at`, `created_at`. Index `(user_id, read_at)`. Messages contain no sensitive assessment content.

## 10. Couples: `wp_psy_invitations`, `wp_psy_couples`, `wp_psy_couple_reports`

### `wp_psy_invitations`
`uuid` UNIQUE, `creator_id`, `assessment_id`, `version_id`, `result_id`, `token_hash CHAR(64)` UNIQUE, `token_enc TEXT` (AES-256-GCM envelope), `status` (`pending`, `accepted`, `completed`, `expired`, `revoked`), `expires_at`, `accepted_by`, `accepted_at`, `couple_id`, `policy_version`, timestamps, `revoked_at`. Indexes: `(creator_id,status)`, `(accepted_by)`, `(result_id)`, `(couple_id)`.

### `wp_psy_couples`
`invitation_id` UNIQUE, `user_a` (creator), `user_b` (partner), `assessment_id`, `result_a`, `result_b`, `status` (`in_progress`, `awaiting_partner`, `completed`, `revoked`), timestamps, `completed_at`. Indexes on users, assessment, status.

### `wp_psy_couple_reports`
`couple_id` UNIQUE, `report_data` JSON, `created_at`. Deleted on withdrawal; the couple and invitation become `revoked`.

## 11. Encryption and migrations notes

- Encryption uses AES-256-GCM with random 12-byte IV and 16-byte tag; key = HMAC-SHA256 of a purpose string with `wp_salt('auth') . wp_salt('secure_auth')`. Ciphertext format: `enc:v1:` + base64(iv|tag|ciphertext).
- Invitation tokens: 24 random bytes hex (192 bits). Lookup uses `hash_hmac('sha256', token, derived_key)`; the plaintext is never stored, only the encrypted copy for re-display to the creator.
- Changing WordPress salts makes existing free-text answers undecryptable and copyable invitation links undecryptable (acceptance by hash still works until expiry). Rotate salts only with a plan and backups.
- Back up all `wp_psy_*` tables and `wp-content/uploads/psy-private` together; restoring only one side breaks package delivery or report consistency.
- Uninstall preserves data by default. Set `PSY_DELETE_DATA_ON_UNINSTALL` to `true` in `wp-config.php` or option `psy_delete_data_on_uninstall` to `1` **before** deleting plugins to drop these tables, options, roles and capabilities. Back up first.
- Retention cleanup (`psy_retention_cleanup`, daily) deletes rows from `wp_psy_audit_log`, `wp_psy_notifications`, abandoned solo `wp_psy_sessions` (+ responses), and expired/revoked `wp_psy_invitations` with their revoked `wp_psy_couples` rows and `wp_psy_couple_reports`. Thresholds live in option `psy_retention_settings` (0 = keep indefinitely). Completed results/reports are not auto-deleted.

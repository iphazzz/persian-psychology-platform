# Administrator Guide

All admin screens are in Persian. This guide names the menus as they appear in wp-admin and explains the configuration formats.

## 1. Menus and roles

| Menu | Capability | Purpose |
|---|---|---|
| آزمون‌های روان‌شناسی → همه آزمون‌ها | `manage_psy_assessments` | List, filter, duplicate, unpublish, delete assessments |
| آزمون‌های روان‌شناسی → دسته‌بندی‌ها | `manage_psy_assessments` | Manage assessment categories |
| آزمون‌های روان‌شناسی → گزارش‌های تحلیلی | `manage_psy_reports` / `view_psy_sensitive_reports` | Global report text settings and (for permitted roles) result list + gated preview |
| آزمون‌های روان‌شناسی → تنظیمات دعوت زوجین | `manage_psy_couples` | Expiry, consent policy version/text, shared report intro/disclaimer, default packages |
| آزمون‌های روان‌شناسی → گزارش‌های مشترک زوجین | `view_psy_sensitive_reports` | List of couples and gated preview of shared reports |
| آزمون‌های روان‌شناسی → نصب محتوای نمونه | `manage_options` | One-click demo content installer |
| داده‌ها و حریم خصوصی → نشست‌ها و پاسخ‌ها | `view_psy_answers` | Raw answer viewer for the privacy officer role; each detail view is audited |
| داده‌ها و حریم خصوصی → گزارش ممیزی | `view_psy_audit_log` | Audit log without answers |
| سوالات متداول (custom post type) | `edit_posts` | FAQ entries shown on the FAQ page |

Roles installed on activation:

- **کارشناس روان‌شناسی (مدیریت محتوا)** (`psy_clinician`): assessment builder, report settings, sensitive report summaries/previews. No raw answers, no couples settings, no audit log. Has `edit_posts` and is exempt from WooCommerce's admin lock-down so wp-admin screens stay reachable.
- **مسئول حریم خصوصی و داده‌ها** (`psy_privacy_officer`): raw answer viewer, audit log, export capability, privacy/settings capability. Does not edit assessments.
- **administrator**: content and settings; **not** raw answers by default. Assign the privacy officer role to a trusted account for raw-answer access.

Every raw-answer detail view logs `sensitive_answers_viewed` with the session/user/assessment IDs. Clinician report previews log `clinical_report_viewed` or `clinical_couples_report_viewed`. Do not copy sensitive data into public channels.

## 2. Assessment builder

Go to **آزمون‌های روان‌شناسی → افزودن آزمون جدید** or edit an existing assessment.

### General fields

- **عنوان / نامک**: title and slug. If slug is empty it is generated; Latin slugs are easier to read in URLs.
- **توضیح آزمون**: shown on the intro page; basic HTML allowed via `wp_kses_post`. Avoid diagnostic or unsupported scientific claims.
- **دسته‌بندی / زمان تقریبی / وضعیت انتشار**.
- **وضعیت تأیید تخصصی**:
  - `تأییدنشده`: report and intro identify content as unapproved educational content.
  - `تأییدشده توسط کارشناس`: requires **نام تأییدکننده محتوا**. Only select this after the named professional has actually reviewed questions, scoring and interpretations. The report displays «تأیید محتوای تخصصی ثبت‌شده در سامانه: …»; it does not claim the platform validated the instrument.
- **این محتوا نمونه نمایشی است**: forces «محتوای نمونه — غیربالینی» labels and blocks the approved status. Use this for demo/sample assessments. Do not present demo assessments as validated clinical tools.
- The non-diagnosis acknowledgement checkbox is required on every save.

### Questions

- Supported types: `single_choice` (one answer from options), `likert` (same data model, layout class for Likert), `short_text`, `long_text` (open text; not scored, stored encrypted, up to 2000 characters).
- Choice/Likert questions require at least two options. Each option has a label and numeric score (decimals allowed). Negative scores are allowed if your scoring model needs them.
- **وزن سؤال** multiplies the option score (and min/max). Zero/blank is normalized to 1.
- **امتیاز معکوس**: for scored question types, the engine uses `reversed = max_option_score + min_option_score − selected_option_score` before applying weight. It is ignored for text questions.
- **بُعد (کلید لاتین)**: dimension key (for example `awareness`). The same key must be used consistently across questions; label it under `dimensions` in Advanced JSON.
- Required questions block completion when unanswered. Optional scored questions that are left unanswered are excluded from both numerator and min/max range (they never lower a score).
- Use row up/down buttons to reorder; the saved order is the display order.

### Bands and scoring

- **مبنای انتخاب سطح**: `percent` compares normalized score 0–100 to band min/max; `total` compares the raw weighted total to band min/max.
- Normalized score = `(total − min_possible) / (max_possible − min_possible) × 100`, clamped 0–100; if max = min it is 0.
- For each band, complete label, min/max, summary, interpretation, strengths, growth, relationship, patterns, exercises, recommendations, product IDs, color. Bands are evaluated in order; the first band containing the value wins. Avoid overlapping ranges and cover the full 0–100 (or total range); if nothing matches, the report receives an empty band and shows only factual score data (no invented text).
- Lists are one item per line. Exercises use `عنوان | توضیح` per line. Product IDs are WooCommerce numeric product IDs (comma/space separated).
- Publish requires at least one band and at least one valid question.

### Save, publish and versioning

- Saving as **پیش‌نویس**: stores the working copy and keeps the assessment out of the public catalogue. If it was published, the public snapshot is archived (existing sessions/results remain intact).
- Saving as **منتشرشده**: saves working questions/settings, creates a new immutable version snapshot, archives the previous published version, and sets the assessment live. Existing in-progress sessions keep their original `version_id`; old reports keep their frozen definition.
- The edit screen lists **تاریخچه نسخه‌های ثبت‌شده**. From there, **ساخت پیش‌نویس از این نسخه** creates a new draft assessment from an old immutable snapshot without touching the original or its reports (audit event `assessment_version_duplicated`).
- **رونوشت** duplicates an assessment as a draft with a `-copy` slug. **خروج از انتشار** hides it without deleting history. **حذف** is refused if any session exists (unpublish instead) to protect records.
- The builder replaces the working question/option rows; IDs in new snapshots may differ from earlier snapshots, which is why sessions never read the working copy.

## 3. Advanced JSON configuration

The textarea accepts one JSON object with optional keys: `dimensions`, `dimension_bands`, `report`, `couples`. Other keys are ignored; `bands`, `scoring`, approval fields are managed by the form. Keys are sanitized to lowercase Latin (`a-z0-9_-`); string values are sanitized as text. Invalid JSON or non-object shapes block saving with an error.

```json
{
  "dimensions": {
    "awareness": { "label": "آگاهی از هیجان‌ها" },
    "regulation": { "label": "تنظیم هیجان" }
  },
  "dimension_bands": {
    "awareness": [
      { "key": "forming", "label": "در حال شکل‌گیری", "min": 0, "max": 49.99, "text": "متن آموزشی تأییدشده برای این بازه." },
      { "key": "strong", "label": "منبع قوت", "min": 50, "max": 100, "text": "متن آموزشی بازه دوم." }
    ]
  },
  "report": {
    "intro": "مقدمه اختصاصی این آزمون (اختیاری؛ در نبود آن مقدمه پیش‌فرض گزارش‌ها استفاده می‌شود).",
    "disclaimer": "سلب مسئولیت اختصاصی (اختیاری).",
    "crisis_notice": "اختیاری؛ فقط با شماره‌ها/اطلاعات واقعی و تأییدشده.",
    "footer_note": "یادداشت پایانی اختیاری.",
    "package_ids": [12, 15]
  },
  "couples": {
    "enabled": true,
    "title": "گزارش مشترک رابطه",
    "intro": "مقدمه گزارش مشترک.",
    "shared_threshold": 12,
    "dimension_texts": {
      "awareness": {
        "label": "آگاهی از هیجان‌ها",
        "shared": "متن وقتی امتیاز دو نفر در این بُعد نزدیک است.",
        "different": "متن جایگزین وقتی تفاوت وجود دارد (اگر a_higher/b_higher نباشد).",
        "a_higher": "متن وقتی امتیاز طرف اول (سازنده دعوت) بالاتر است.",
        "b_higher": "متن وقتی امتیاز طرف دوم (همسر) بالاتر است."
      }
    },
    "sections": {
      "shared": ["متن اختیاری برای نقاط اشتراک"],
      "differences": ["متن اختیاری برای تفاوت‌های ارتباطی"],
      "needs": ["بینش درباره نیازهای عاطفی"],
      "strengths": ["نقاط قوت رابطه"],
      "conflict": ["زمینه‌های احتمالی تعارض"],
      "patterns": ["الگوهای ارتباطی"]
    },
    "exercises": [
      { "title": "عنوان تمرین مشترک", "description": "توضیح کوتاه و قابل انجام." }
    ],
    "recommendations": ["راهکار اول", "راهکار دوم"],
    "package_ids": [15],
    "disclaimer_extra": "متن تکمیلی سلب مسئولیت مشترک."
  }
}
```

How couples content is assembled:

- Each dimension present in both results is compared. `diff = |a_percent − b_percent|`. If `diff ≤ shared_threshold` (percentage points, 0–100), status is «هم‌راستا» and the `shared` text is used; otherwise status is «تفاوت» and `a_higher` or `b_higher` (fallback `different`) is used.
- Dimension texts are appended to `sections.shared` / `sections.differences` along with authored `sections.*` entries. Empty sections are omitted in the template.
- Use `couples.enabled = true` only on assessments that have a meaningful partner version and authored report copy. Without configured copy, the report still shows factual side-by-side bars and a neutral factual sentence for differing dimensions, but no invented interpretation.
- No overall compatibility score is computed anywhere. Do not add predictions or diagnoses in these texts.
- `shared_threshold` is a presentation threshold for “near vs different”, not a clinical cut-off.

## 4. Report administration

- **گزارش‌های تحلیلی → متن‌ها و تنظیمات گزارش**: default intro, disclaimer (required; falls back to default if emptied), optional crisis notice, footer note, and whether the PDF/print button is shown. Crisis notice must contain real, verified services; do not invent hotline numbers.
- **نتایج کاربران** (requires `view_psy_sensitive_reports`): lists result metadata (id, assessment, user display name, normalized percent, band, date). Clicking **مشاهده گزارش** opens the rendered report in wp-admin, builds it if not already stored, logs `clinical_report_viewed`, and offers print/PDF. Raw answers are not shown here.
- Print/PDF uses the browser's print engine with a dedicated print stylesheet (A4, RTL, Persian typography, hidden admin/site chrome, `print-color-adjust: exact`). In the browser print dialog choose “Save as PDF”.
- Reports are frozen into `wp_results.report_data` when completed (and lazily if missing). Editing assessment bands later does not rewrite old reports.

## 5. Couples administration

- **تنظیمات دعوت زوجین**:
  - `expiry_days` 1–60 (default 7).
  - `policy_version` (Latin, ≤20 chars) and `consent_text`. Increase the version when the consent text changes meaningfully; each consent record stores the version shown.
  - Shared report intro/disclaimer/footer and default package IDs. Assessment-specific copy lives in that assessment's `couples` JSON.
- **گزارش‌های مشترک زوجین** lists couples with participant names/IDs, status, dates and report availability. Preview opens the shared report as «طرف اول / طرف دوم» (no names inside the report), logs `clinical_couples_report_viewed`, and prints/PDFs via the same browser print flow.
- Participants control their own invitations from **دعوت از همسر** on the site: create, copy link, view status, revoke pending invitations, continue the partner assessment, view the report, and withdraw sharing (deletes the shared report for both).
- If an assessment is edited/unpublished after an invitation is created, acceptance still uses the invitation's pinned version. Keep the assessment archived rather than deleting it; deletion is refused while sessions exist.

## 6. WooCommerce package content

In **Products → Edit product**, the **محتوای پکیج آموزشی** meta box lets you add ordered sections:

- **متن آموزشی**: rich-enough text (basic HTML allowed) displayed in the secure viewer.
- **ویدیو / صوت / PDF**: enter the relative file name inside `wp-content/uploads/psy-private/` (for example `session-1.mp4`). Allowed extensions: pdf, mp4, m4v, webm, ogv, mp3, m4a, wav, ogg.
- Saving sections marks the product virtual. A product without materials can still be sold, but the viewer says content is being prepared.
- Customers only see materials after a paid order (`processing`/`completed`) tied to their account. The viewer logs `package_viewed`; streaming logs `package_material_viewed`; denied attempts log `package_access_denied`.
- Media/PDF links are nonce-protected (valid for the nonce lifetime, typically 12–24h) and still require login + purchase on each request. Treat them as private; do not copy them to public pages.
- Product images: demo products have none and use a branded SVG placeholder. Upload real images in the product editor.

## 7. Demo content and replacing it

- Installer: **آزمون‌های روان‌شناسی → نصب محتوای نمونه**.
- Re-running is idempotent for pages/posts/FAQs/products (matched by demo meta/slug) and assessments (matched by slug). It does not overwrite existing demo content, so delete/rename old demo assessments if you want a fresh sample seed with new product links.
- Sample assessments remain non-clinical demo content. To create real content: duplicate a sample or create a new assessment, replace all questions/options/bands/JSON with approved material, set `is_demo` off, choose «تأییدشده», enter the approver's real name, and publish. The demo page/legal copy must also be replaced.
- See `docs/demo-content.md` for the itemized list.

## 8. Privacy operations

- **Privacy requests**: users submit export/erase requests from the dashboard; WordPress emails a confirmation link. Process under **Tools → Export Personal Data** and **Tools → Erase Personal Data**. The privacy officer role (`مسئول حریم خصوصی و داده‌ها`) includes the WordPress privacy capabilities needed to open these tools. The platform exporter requires `export_psy_data` and the eraser requires `manage_psy_privacy`; an ordinary administrator running these tools without the privacy role sees only an access note (export) or a “platform data retained” message (erase), so raw answers are not exposed or silently deleted. Platform export includes results, report text, the user's own answers, consent history, and couples reports/invitations; the eraser removes assessment data, notifications, consents, couples records and anonymizes audit actor/IP.
- **Roles recap (updated)**: the privacy officer role receives `export_others_personal_data`, `erase_others_personal_data`, `manage_privacy_options` and `edit_posts` (the last one so WordPress displays the Tools menu). Because WordPress maps those privacy capabilities to `manage_options`, the plugin's `map_meta_cap` filter maps them to `manage_psy_privacy` for accounts that hold it, so the privacy officer can open and process Tools → Export/Erase Personal Data without full `manage_options`. It remains a low-privilege role: no plugin/theme management, no raw Woo settings, no assessment builder.
- **WooCommerce orders** are processed by WooCommerce's privacy tools; the platform does not delete orders.
- **Raw answers**: **داده‌ها و حریم خصوصی → نشست‌ها و پاسخ‌ها** lists sessions; opening details decrypts free-text answers and logs the access. Only grant `مسئول حریم خصوصی و داده‌ها` to trusted staff.
- **Retention**: configure **داده‌ها و حریم خصوصی → نگهداری داده‌ها** (requires `manage_psy_privacy`). A daily WP-Cron event (`psy_retention_cleanup`) removes: audit log rows older than `audit_days` (default 730; 0 = keep), notifications older than `notification_days` (180), abandoned solo in-progress sessions older than `incomplete_days` (90), and expired/revoked invitations plus their revoked couple records and shared reports older than `invitation_days` (90). Completed individual results and reports are **not** auto-deleted; define an internal policy and remove them through user erasure or manual action. Test WP-Cron on the host (`DISABLE_WP_CRON` setups need a real cron hitting `wp-cron.php`).
- **Consent records**: visible to the user under **داشبورد → حریم خصوصی**. Couples sharing is withdrawn from the couples page (deletes the report) rather than from the consent list.

## 9. Notifications and audit log

- Notifications are created on report completion, invitation acceptance, shared-report completion and withdrawal. Users can mark all as read. No sensitive answers are included.
- Audit log contains actor ID, action, object reference, safe metadata, hashed IP and date. It never stores answer text, report bodies, tokens or email content. Audit rows for erased users keep accountability records with actor ID = 0 and IP hash cleared.

## 10. Customizer and menu management

- **Appearance → Customize → تنظیمات قالب آرام‌نگار** controls brand, colors, contact info, homepage copy and legal placeholders. Empty contact/legal fields are hidden; do not invent registrations/credentials.
- Menus are managed under **Appearance → Menus** (locations: منوی اصلی, منوی پانویس). The demo installer creates and assigns menus; edit or replace them as needed.
- Auth pages rely on their assigned template plus `_psy_auth_view` meta (login, register, lost, reset). If you create replacement auth pages, assign **ورود و ثبت‌نام** template and set `_psy_auth_view` (or keep slugs `login`, `register`, `lost-password`, `reset-password`).
- Core page mapping is stored in option `psy_core_pages`; links across plugins use this map. If you delete a core page, recreate it or update the mapping via the demo installer.

## 11. Maintenance notes

- Back up DB + `uploads/psy-private` together before updates.
- Do not change WordPress salts without planning for encrypted content/invitation links.
- Uninstall keeps data by default. To wipe platform data on plugin deletion, set `PSY_DELETE_DATA_ON_UNINSTALL` true or option `psy_delete_data_on_uninstall` = 1 first; back up.
- Keep the privacy officer role assigned even if the site owner is the only administrator, or raw answers will be inaccessible through the admin UI (by design).

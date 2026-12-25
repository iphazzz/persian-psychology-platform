# Demo Content

The one-click installer is available at **آزمون‌های روان‌شناسی → نصب محتوای نمونه** (capability `manage_options`). It exists so the platform can be exercised end-to-end on a fresh install. **All sample assessments are demonstration content, not validated clinical instruments.**

## What the installer creates

### Pages

| Key | Title | Slug | Template / Content |
|---|---|---|---|
| home | صفحه اصلی | `home` | Static front page (`front-page.php` renders the homepage) |
| about | درباره ما | `about` | `page-templates/template-about.php` + sample mission/principles copy |
| contact | تماس با ما | `contact` | `page-templates/template-contact.php` + contact form and Customizer contact details |
| faq | سوالات متداول | `faq` | `page-templates/template-faq.php` + FAQ custom post type |
| services | خدمات ما | `services` | `page-templates/template-services.php` |
| assessments | آزمون‌های روان‌شناسی | `assessments` | `template-app.php` + `[psy_assessment_app]` |
| history | تاریخچه نتایج | `results-history` | `template-app.php` + `[psy_results_history]` |
| couples | دعوت از همسر | `couples` | `template-app.php` + `[psy_couples_app]` |
| dashboard | داشبورد کاربری | `dashboard` | `template-app.php` + `[psy_dashboard]` |
| login | ورود | `login` | `template-auth.php`, `_psy_auth_view=login` |
| register | ثبت‌نام | `register` | `template-auth.php`, `_psy_auth_view=register` |
| lost_password | بازیابی رمز عبور | `lost-password` | `template-auth.php`, `_psy_auth_view=lost` |
| reset_password | تعیین رمز عبور جدید | `reset-password` | `template-auth.php`, `_psy_auth_view=reset` |
| blog | وبلاگ | `blog` | Posts page (`home.php` lists posts) |
| terms | قوانین و مقررات | `terms` | `template-legal.php` + sample legal text |
| privacy | حریم خصوصی | `privacy` | `template-legal.php` + sample privacy policy |

### WooCommerce pages (when WooCommerce is active)

| Key | Option | Slug | Title | Content |
|---|---|---|---|---|
| store | `woocommerce_shop_page_id` | `store` | فروشگاه پکیج‌ها | Shop archive |
| cart | `woocommerce_cart_page_id` | `cart` | سبد خرید | `[woocommerce_cart]` |
| checkout | `woocommerce_checkout_page_id` | `checkout` | تسویه حساب | `[woocommerce_checkout]` |
| account | `woocommerce_myaccount_page_id` | `account` | حساب کاربری | `[woocommerce_my_account]` (theme redirects to dashboard) |

Existing Woo pages are reused; stock English titles/slugs are replaced with the Persian titles/slugs above. Other existing titles are preserved.

### Menus and settings
- Classic menus «منوی اصلی آرام‌نگار» (home, assessments, store, couples, blog, about, contact) and «منوی پانویس آرام‌نگار» (about, services, FAQ, contact, terms, privacy); assigned to theme locations if created/empty.
- `show_on_front=page`, `page_on_front=home`, `page_for_posts=blog`.
- `users_can_register=1`, `default_role=subscriber`.
- `blogname` set to «آرام‌نگار» and `blogdescription` to «روان‌شناسی برای زندگی روزمره» only if stock/empty English defaults are detected.
- `psy_core_pages` map updated with created page IDs.

### Sample FAQs, articles and products
- **FAQs (8):** nature of assessments, resume/save, who sees answers, couples report workflow, no compatibility score, partner confidentiality, package access, data export/erasure.
- **Blog category:** «مقالات روان‌شناسی» (`psychology-articles`).
- **Sample posts (3):** listening to feelings without judgment; difficult conversations from blame to need; healthy boundaries and saying no. Educational tone, no fabricated statistics or claims.
- **Product categories:** «پکیج‌های خودشناسی» (`self-awareness-packages`), «پکیج‌های رابطه» (`relationship-packages`).
- **Sample products (3):**
  - «پکیج هفت‌روزه خودشناسی»
  - «پکیج گفت‌وگوی سازنده در رابطه»
  - «پکیج شناخت نیازهای عاطفی زوجین»
  - Each has 3 text materials, virtual status, no images (branded placeholder used by the theme).
  - Prices adapt to the store currency at install time: IRR `4900000/6900000/3900000`, IRT `490000/690000/390000`, other currencies `49/69/39` as clearly placeholder values. Set currency and review prices before selling.

### Sample assessments (all `is_demo=1`, `approval_status=unapproved`, published)

1. **خودآگاهی و مدیریت استرس (نسخه نمونه)** — slug `self-awareness-stress`, category خودشناسی و مدیریت استرس, ~12 minutes, 8 Likert items (2 reverse-scored), dimensions: آگاهی از هیجان‌ها، تنظیم هیجان، مرزهای سالم، خودشفقت‌وری. Bands: نیازمند توجه و تمرین (0–33.99), در حال شکل‌گیری (34–66.99), متعادل و آگاه (67–100). Related package: self-awareness package.
2. **سبک‌های ارتباطی در رابطه (نسخه نمونه)** — slug `relationship-patterns`, category روابط و زوجین, ~12 minutes, 8 Likert items (2 reverse-scored), dimensions: گوش دادن فعال، بیان نیاز و احساس، مدیریت تعارض، همدلی و دیدگاه‌گیری. Bands: فضای رشد / در حال تقویت / مهارت‌های پایدار. Couples enabled (threshold 12) with full couples dimension texts, sections, recommendations, exercises and relationship package. Related package: communication package.
3. **شناخت و بیان نیازهای عاطفی (نسخه نمونه)** — slug `emotional-needs`, category روابط و زوجین, ~8 minutes, 6 Likert items, dimensions: امنیت و قابل‌اعتماد بودن، قدردانی و دیده‌شدن، فضای شخصی و استقلال، همراهی و نزدیکی. Bands: نیاز به شفاف‌سازی / در حال شناخت نیازها / بیان روشن نیازها. Couples enabled (threshold 12) with authored couples texts. Related package: couples needs package.

These items are **generic self-reflection prompts created for demonstration**, not adapted validated instruments. Scores are 1–5 Likert values with simple weighted sums; reverse items use `min + max − raw` on the option range. All reports display a demo/non-clinical notice.

## Idempotency and re-running

- Pages/posts/FAQs/products are matched by `_psy_demo_key` or slug; existing ones are reused, not overwritten. A page that still uses the default template gets the correct page template assigned.
- Assessments are matched by slug; existing ones are skipped. If products were created after assessments (for example WooCommerce was activated later), existing sample assessments keep their old empty product IDs; edit them or remove them and reseed.
- The installer is intentionally additive; it does not delete content. To reset, remove demo content manually, or use a fresh staging database.

## Replacing demo content before launch

1. Review/replace every sample assessment (questions, options, scores, weights, reverse flags, bands, interpretations, exercises, recommendations, couples copy) with content supplied or approved by a qualified psychology professional.
2. In each real assessment: turn off «نمونه», set approval to «تأییدشده», enter the real approver's name, verify publication creates a new version.
3. Replace sample packages, prices, materials, product images and blog posts. Add private media/PDF files only under `uploads/psy-private`.
4. Replace the sample legal/privacy text with reviewed policies and add the real business name, registration/license, address and contact details in the Customizer (do not invent them).
5. Change the placeholder brand «آرام‌نگار» and tagline if desired; update site title/tagline and logo.
6. Test again with a non-demo assessment to confirm the demo labels disappear and the approved-content notice shows correctly.
7. The demo installer previously enabled user registration; confirm this is still desired for production.

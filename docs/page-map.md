# Page and Route Map

The platform uses dynamic WordPress pages + templates + shortcodes rather than duplicating static pages. All 38 requested public routes are covered.

| # | Requested page | How it is delivered | Template / handler | Seeder key / slug |
|---|---|---|---|---|
| 1 | صفحه اصلی | Static front page | `front-page.php` (hero, assessments, packages, couples, process, articles, FAQ, CTA) | `home` / `home` |
| 2 | درباره ما | Page + template | `page-templates/template-about.php` | `about` / `about` |
| 3 | تماس با ما | Page + template + working contact form | `template-contact.php`, `inc/contact.php` | `contact` / `contact` |
| 4 | سوالات متداول | Page + template + FAQ CPT | `template-faq.php`, `psy_faq` post type | `faq` / `faq` |
| 5 | خدمات ما | Page + template | `template-services.php` | `services` / `services` |
| 6 | فروشگاه پکیج‌ها | WooCommerce shop archive | Woo template + theme wrapper + `woocommerce.css` | `store` / `store` |
| 7 | دسته‌بندی پکیج‌ها | WooCommerce product category archive | Woo archive + theme wrapper | product categories |
| 8 | جزئیات پکیج | WooCommerce single product | Woo single-product + theme hooks | products |
| 9 | سبد خرید | WooCommerce cart page | `[woocommerce_cart]` + theme skin | `cart` / `cart` |
| 10 | تسویه حساب | WooCommerce checkout page (login required redirect) | `[woocommerce_checkout]` + theme skin | `checkout` / `checkout` |
| 11 | تأیید سفارش | WooCommerce order-received endpoint of checkout | Woo template + theme skin | via checkout |
| 12 | آزمون‌های روان‌شناسی | App page; catalogue listing | `template-app.php` + `[psy_assessment_app]` (`PSY_Frontend::render_catalogue`) | `assessments` / `assessments` |
| 13 | دسته‌بندی آزمون‌ها | Same app page with `?psy_cat=<slug>` filter | `PSY_Frontend::render_catalogue()` | assessment categories |
| 14 | معرفی آزمون | Same app page with `?psy_assessment=<id>` | `PSY_Frontend::render_intro_view()` | published assessment |
| 15 | شروع آزمون | POST `admin_post_psy_start_assessment` (nonce, login, rate limit) → creates/reuses session | `PSY_Frontend::handle_start()` | — |
| 16 | پاسخ‌گویی مرحله‌ای | Same app page with `?psy_session=<uuid>` | `render_session_view()` + `admin_post_psy_save_step` + REST autosave | — |
| 17 | ادامه آزمون ذخیره‌شده | Dashboard assessments tab / results history page; session URL reloads saved index | `[psy_results_history]`, dashboard, `render_session_view()` | `history` / `results-history`; `dashboard` |
| 18 | تکمیل آزمون | Server step completion → scoring → redirect to result | `PSY_Session_Service::complete()` | — |
| 19 | نتیجه آزمون | Same app page with `?psy_result=<id>` | `render_result_view()` → reports plugin | — |
| 20 | گزارش تحلیلی تخصصی | Rendered report on result page + print/PDF view `&psy_report_print=1` | `PSY_Report_Renderer`, `templates/report.php`, `report.css` | — |
| 21 | تمرین‌ها و راهکارهای پیشنهادی | Sections of the report (exercises + recommendations) | `templates/report.php` sections | authored band content |
| 22 | تاریخچه نتایج | Dedicated app page + dashboard tab | `[psy_results_history]` / dashboard reports | `history` / `results-history` |
| 23 | دعوت از همسر | App page default route + dashboard invitations tab | `template-app.php` + `[psy_couples_app]` | `couples` / `couples` |
| 24 | پذیرش دعوت | Same app page with `?psy_invite=<token>` | `PSY_Couples_Frontend::render_invite()` + `admin_post_psy_couples_accept` | — |
| 25 | وضعیت آزمون زوجین | Same app page with `?psy_couple=<invitation uuid>` | `render_couple()` → `render_status_view()` | — |
| 26 | گزارش مشترک زوجین | Same app page with `?psy_couple=<uuid>&psy_view=report` | `PSY_Couples_Report_Engine`, `templates/couple-report.php` | — |
| 27 | ورود | Auth page | `template-auth.php` (`_psy_auth_view=login`) + `admin_post_nopriv_psy_login` | `login` / `login` |
| 28 | ثبت‌نام | Auth page | `template-auth.php` (`register`) + `admin_post_nopriv_psy_register` | `register` / `register` |
| 29 | بازیابی رمز عبور | Lost + reset auth pages with Persian email flow | `template-auth.php` (`lost`, `reset`) + lost/reset handlers | `lost_password` / `lost-password`; `reset_password` / `reset-password` |
| 30 | داشبورد کاربری | App page shortcode with `?psy_tab=<tab>` | `template-app.php` + `[psy_dashboard]`, `inc/dashboard.php` | `dashboard` / `dashboard` |
| 31 | پکیج‌های خریداری‌شده | Dashboard tab `packages` + viewer `&psy_package=<product id>` | `PSY_WooCommerce::get_purchased_product_ids`, `render_package_viewer` | — |
| 32 | سوابق سفارش‌ها | Dashboard tab `orders` + `&psy_order=<id>` | `psy_dashboard_orders()` with ownership check | — |
| 33 | پروفایل و تنظیمات حساب | Dashboard tab `settings` | `psy_dashboard_settings()` + update/password handlers | — |
| 34 | وبلاگ | Posts page | `home.php` (post grid, category pills, pagination) | `blog` / `blog` |
| 35 | دسته‌بندی مقالات | Category archive | `archive.php` (also tags/date archives) | `psychology-articles` |
| 36 | صفحه مقاله | Single post | `single.php` (hero, meta, content, related posts) | sample posts |
| 37 | قوانین و مقررات | Legal page template + sample legal copy | `template-legal.php` | `terms` / `terms` |
| 38 | حریم خصوصی | Legal page template + sample privacy policy | `template-legal.php` | `privacy` / `privacy` |

## Additional screens

- Search results (`search.php`), 404 (`404.php`), generic pages (`page.php`).
- Dashboard tabs: overview, assessments, reports, packages, orders, invitations, notifications, settings, privacy.
- Print view for individual reports and shared couples reports (`data-psy-print` / `?psy_report_print=1`).
- WP admin screens: assessments list/builder/categories, demo installer, results/report settings, couples settings/reports, sessions/raw answers, audit log, FAQ CPT, product materials meta box.

## Access notes

- Private/account routes: result/report, session, couples status/report/invite, dashboard, auth pages, cart, checkout, account. `noindex` is applied via `wp_robots`; owners/participants are verified server-side on each request.
- Public catalogue and assessment intro are indexable; auth/session/result routes are not.
- Dashboard and couples screens embed the same shortcodes/components rather than duplicate templates.

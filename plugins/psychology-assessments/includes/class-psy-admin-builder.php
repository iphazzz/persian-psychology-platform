<?php
/**
 * Assessment builder form rendering and parsing.
 *
 * @package PsychologyAssessments
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PSY_Admin_Builder {

    /**
     * Render the full assessment edit screen.
     *
     * @param object|null $assessment Assessment row or null for new.
     * @param array       $questions  Current questions.
     * @param array       $settings   Normalized settings.
     */
    public static function render_edit_page( $assessment, $questions, $settings ) {
        $is_new     = ! $assessment;
        $status     = $assessment ? $assessment->status : 'draft';
        $bands      = isset( $settings['bands'] ) && is_array( $settings['bands'] ) ? array_values( $settings['bands'] ) : array();
        $categories = PSY_Assessments_Repository::get_categories();

        if ( ! $bands && $is_new ) {
            $bands = array(
                array(
                    'key'            => '',
                    'label'          => '',
                    'min'            => '',
                    'max'            => '',
                    'summary'        => '',
                    'interpretation' => '',
                    'strengths'      => array(),
                    'growth'         => array(),
                    'relationship'   => array(),
                    'patterns'       => array(),
                    'exercises'      => array(),
                    'recommendations'=> array(),
                    'product_ids'    => array(),
                    'color'          => 'sage',
                ),
            );
        }

        $advanced = array(
            'dimensions'      => $settings['dimensions'],
            'dimension_bands' => $settings['dimension_bands'],
            'report'          => $settings['report'],
            'couples'         => $settings['couples'],
        );
        $advanced_json = wp_json_encode( $advanced, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        ?>
        <div class="wrap psy-admin-wrap psy-builder">
            <h1><?php echo $is_new ? 'افزودن آزمون روان‌شناسی' : 'ویرایش آزمون روان‌شناسی'; ?></h1>
            <?php if ( ! $is_new ) : ?>
                <p class="description">
                    شناسه: <strong><?php echo esc_html( (string) $assessment->id ); ?></strong>
                    | نسخه منتشرشده: <strong><?php echo esc_html( $assessment->version ? psy_persian_digits( (int) $assessment->version ) : 'منتشر نشده' ); ?></strong>
                    | آخرین ویرایش: <?php echo esc_html( psy_jalali_date( $assessment->updated_at, true ) ); ?>
                </p>
            <?php endif; ?>

            <?php if ( $status === 'published' && ! $is_new ) : ?>
                <div class="notice notice-info inline"><p>این آزمون منتشر شده است. با ذخیره در وضعیت «منتشرشده»، نسخه جدیدی ساخته می‌شود؛ نشست‌های در حال انجام و گزارش‌های قبلی همچنان از نسخه ثبت‌شده خود استفاده می‌کنند. برای ویرایش بدون انتشار، وضعیت را «پیش‌نویس» بگذارید.</p></div>
            <?php endif; ?>

            <?php if ( ! $is_new ) : ?>
                <?php $versions = PSY_Assessments_Repository::get_versions( (int) $assessment->id ); ?>
                <?php if ( $versions ) : ?>
                    <details class="psy-admin-panel psy-version-history">
                        <summary><strong>تاریخچه نسخه‌های ثبت‌شده (<?php echo esc_html( psy_persian_digits( count( $versions ) ) ); ?> نسخه)</strong> — برای مشاهده و ساخت پیش‌نویس از یک نسخه قدیمی باز کنید</summary>
                        <p class="description">نسخه‌های منتشرشده تغییرناپذیرند. «ساخت پیش‌نویس از این نسخه» یک آزمون جدید پیش‌نویس با همان سؤالات، امتیازدهی و تنظیمات می‌سازد و آزمون اصلی و گزارش‌های قبلی را تغییر نمی‌دهد.</p>
                        <table class="widefat striped psy-admin-table">
                            <thead><tr><th>نسخه</th><th>وضعیت</th><th>تاریخ انتشار</th><th>تاریخ ایجاد</th><th>عملیات</th></tr></thead>
                            <tbody>
                            <?php foreach ( $versions as $version_row ) : ?>
                                <tr>
                                    <td><?php echo esc_html( psy_persian_digits( (int) $version_row->version ) ); ?></td>
                                    <td><?php echo esc_html( 'published' === $version_row->status ? 'منتشرشده' : 'آرشیوشده' ); ?></td>
                                    <td><?php echo esc_html( $version_row->published_at ? psy_jalali_date( $version_row->published_at, true ) : '—' ); ?></td>
                                    <td><?php echo esc_html( psy_jalali_date( $version_row->created_at, true ) ); ?></td>
                                    <td>
                                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-inline-action">
                                            <input type="hidden" name="action" value="psy_duplicate_version">
                                            <input type="hidden" name="version_id" value="<?php echo esc_attr( (string) $version_row->id ); ?>">
                                            <?php wp_nonce_field( 'psy_duplicate_version_' . (int) $version_row->id ); ?>
                                            <button type="submit" class="button button-small">ساخت پیش‌نویس از این نسخه</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </details>
                <?php endif; ?>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psy-admin-form psy-assessment-form" data-psy-assessment-form>
                <input type="hidden" name="action" value="psy_save_assessment">
                <input type="hidden" name="assessment_id" value="<?php echo esc_attr( (string) ( $assessment->id ?? 0 ) ); ?>">
                <?php wp_nonce_field( 'psy_save_assessment' ); ?>

                <section class="psy-admin-panel" aria-labelledby="psy-panel-general">
                    <h2 id="psy-panel-general">۱. اطلاعات کلی و وضعیت انتشار</h2>
                    <div class="psy-admin-grid psy-admin-grid--2">
                        <label>
                            <span>عنوان آزمون <b class="psy-required">*</b></span>
                            <input type="text" name="title" required maxlength="255" class="large-text" value="<?php echo esc_attr( $assessment->title ?? '' ); ?>" placeholder="مثلاً: خودآگاهی و مدیریت استرس">
                        </label>
                        <label>
                            <span>نامک (برای نشانی صفحه؛ اختیاری)</span>
                            <input type="text" name="slug" maxlength="100" class="large-text" dir="ltr" value="<?php echo esc_attr( $assessment->slug ?? '' ); ?>" placeholder="self-awareness-stress">
                            <small>اگر خالی بماند از عنوان ساخته می‌شود. برای خوانایی بهتر از حروف لاتین و خط تیره استفاده کنید.</small>
                        </label>
                    </div>

                    <label class="psy-admin-field-full">
                        <span>توضیح آزمون</span>
                        <textarea name="description" rows="5" class="large-text" placeholder="این آزمون چه چیزی را بررسی می‌کند و برای چه کسانی مناسب است؟"><?php echo esc_textarea( $assessment->description ?? '' ); ?></textarea>
                        <small>این متن در صفحه معرفی آزمون نمایش داده می‌شود. از ادعای تشخیصی، درمانی یا علمی بدون مستند خودداری کنید.</small>
                    </label>

                    <div class="psy-admin-grid psy-admin-grid--4">
                        <label>
                            <span>دسته‌بندی</span>
                            <select name="category_id" class="widefat">
                                <option value="0">بدون دسته‌بندی</option>
                                <?php foreach ( $categories as $term ) : ?>
                                    <option value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php selected( (int) ( $assessment->category_id ?? 0 ), (int) $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <span>زمان تقریبی (دقیقه)</span>
                            <input type="number" name="estimated_minutes" min="1" max="240" step="1" value="<?php echo esc_attr( (string) ( $assessment->estimated_minutes ?? 10 ) ); ?>" class="widefat">
                        </label>
                        <label>
                            <span>وضعیت انتشار</span>
                            <select name="status" class="widefat">
                                <option value="draft" <?php selected( $status, 'draft' ); ?>>پیش‌نویس (غیرعمومی)</option>
                                <option value="published" <?php selected( $status, 'published' ); ?>>منتشرشده</option>
                            </select>
                        </label>
                        <label>
                            <span>وضعیت تأیید تخصصی</span>
                            <select name="approval_status" class="widefat" data-psy-approval-select>
                                <option value="unapproved" <?php selected( $settings['approval_status'], 'unapproved' ); ?>>تأییدنشده</option>
                                <option value="approved" <?php selected( $settings['approval_status'], 'approved' ); ?>>تأییدشده توسط کارشناس</option>
                            </select>
                        </label>
                    </div>

                    <div class="psy-admin-grid psy-admin-grid--2">
                        <label>
                            <span>نام تأییدکننده محتوا (در صورت انتخاب «تأییدشده» الزامی است)</span>
                            <input type="text" name="approved_by_name" maxlength="180" class="large-text" value="<?php echo esc_attr( $settings['approved_by_name'] ); ?>" placeholder="نام و عنوان تخصصی کارشناس بررسی‌کننده">
                            <small>با انتخاب «تأییدشده» تأیید می‌کنید که سؤالات، امتیازدهی و تفسیرها توسط این کارشناس بررسی و تأیید شده است. در صورت نبود تأیید واقعی، این گزینه را انتخاب نکنید.</small>
                        </label>
                        <div class="psy-admin-checks">
                            <label><input type="checkbox" name="is_demo" value="1" <?php checked( ! empty( $assessment->is_demo ) ); ?>> این محتوا نمونه نمایشی است (برچسب «غیربالینی» در سایت نمایش داده می‌شود)</label>
                            <label><input type="checkbox" name="acknowledge_no_diagnosis" value="1" required> تأیید می‌کنم این آزمون به‌عنوان ابزار تشخیص پزشکی یا جایگزین درمان ارائه نمی‌شود.</label>
                            <?php if ( ! empty( $settings['approved_at'] ) ) : ?>
                                <p class="description">تاریخ ثبت تأیید: <?php echo esc_html( psy_jalali_date( $settings['approved_at'], true ) ); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <section class="psy-admin-panel" aria-labelledby="psy-panel-questions">
                    <div class="psy-admin-panel__head">
                        <div>
                            <h2 id="psy-panel-questions">۲. سؤالات آزمون</h2>
                            <p class="description">سؤال‌ها به‌ترتیب نمایش داده می‌شوند. سؤال چندگزینه‌ای و لیکرت امتیاز دارند؛ سؤال متنی برای پاسخ‌های باز است و در امتیازدهی شرکت نمی‌کند. امتیاز گزینه‌ها می‌تواند عدد صحیح یا اعشاری باشد.</p>
                        </div>
                    </div>

                    <div class="psy-admin-repeater" data-psy-repeater="questions" data-placeholder="__QIDX__" data-min="0" data-next-index="<?php echo esc_attr( (string) count( $questions ) ); ?>">
                        <div class="psy-repeater__rows" data-psy-rows>
                            <?php foreach ( array_values( $questions ) as $index => $question ) : ?>
                                <?php self::render_question_row( $index, $question ); ?>
                            <?php endforeach; ?>
                        </div>
                        <template data-psy-template="question-row">
                            <?php self::render_question_row( '__QIDX__', array() ); ?>
                        </template>
                        <p><button type="button" class="button button-secondary" data-psy-add-row="questions">افزودن سؤال</button></p>
                    </div>
                </section>

                <section class="psy-admin-panel" aria-labelledby="psy-panel-scoring">
                    <h2 id="psy-panel-scoring">۳. امتیازدهی و سطوح تفسیری</h2>
                    <p class="description">
                        امتیاز هر بعد از مجموع امتیاز گزینه‌ها ضرب در وزن سؤال محاسبه می‌شود. سؤال «معکوس» با فرمول «بیشترین + کمترین − امتیاز خام» معکوس می‌شود و سپس وزن اعمال می‌گردد.
                        سطح تفسیری بر اساس مبنا انتخاب می‌شود. برای تفسیر درصدی، بازه‌ها را بین ۰ تا ۱۰۰ وارد کنید.
                    </p>
                    <label class="psy-admin-inline-field">
                        <span>مبنای انتخاب سطح تفسیری</span>
                        <select name="band_basis">
                            <option value="percent" <?php selected( $settings['scoring']['band_basis'], 'percent' ); ?>>درصد امتیاز نسبی (۰ تا ۱۰۰)</option>
                            <option value="total" <?php selected( $settings['scoring']['band_basis'], 'total' ); ?>>امتیاز خام کل</option>
                        </select>
                    </label>

                    <div class="psy-admin-repeater" data-psy-repeater="bands" data-placeholder="__BIDX__" data-min="0" data-next-index="<?php echo esc_attr( (string) count( $bands ) ); ?>">
                        <div class="psy-repeater__rows" data-psy-rows>
                            <?php foreach ( array_values( $bands ) as $index => $band ) : ?>
                                <?php self::render_band_row( $index, $band ); ?>
                            <?php endforeach; ?>
                        </div>
                        <template data-psy-template="band-row">
                            <?php self::render_band_row( '__BIDX__', array() ); ?>
                        </template>
                        <p><button type="button" class="button button-secondary" data-psy-add-row="bands">افزودن سطح تفسیری</button></p>
                    </div>
                </section>

                <section class="psy-admin-panel" aria-labelledby="psy-panel-advanced">
                    <h2 id="psy-panel-advanced">۴. پیکربندی پیشرفته (ابعاد، گزارش و زوجین)</h2>
                    <p class="description">
                        این بخش تنظیمات ساختاریافته زیر را به‌صورت JSON نگهداری می‌کند: <code>dimensions</code> (برچسب ابعاد)، <code>dimension_bands</code> (تفسیر درصدی هر بعد)، <code>report</code> (متن اختصاصی گزارش) و <code>couples</code> (پیکربندی گزارش مشترک).
                        فقط در صورت آشنایی با ساختار JSON ویرایش کنید. راهنمای کامل و نمونه‌ها در <code>docs/admin-guide.md</code> آمده است.
                    </p>
                    <label class="psy-admin-field-full">
                        <span>JSON پیشرفته</span>
                        <textarea name="advanced_json" rows="18" class="large-text code" dir="ltr" spellcheck="false"><?php echo esc_textarea( $advanced_json ); ?></textarea>
                    </label>
                </section>

                <div class="psy-admin-savebar">
                    <button type="submit" class="button button-primary button-hero">ذخیره آزمون</button>
                    <a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'psy-assessments' ), admin_url( 'admin.php' ) ) ); ?>">بازگشت به فهرست</a>
                    <span class="description">در وضعیت «منتشرشده»، نسخه جدید ثبت و برای کاربران قابل استفاده می‌شود.</span>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * Render one question repeater row.
     *
     * @param int|string $index    Question index or placeholder.
     * @param array      $question Question data.
     */
    public static function render_question_row( $index, $question ) {
        $question = wp_parse_args( $question, array(
            'question_key'   => '',
            'type'           => 'single_choice',
            'prompt'         => '',
            'help_text'      => '',
            'required'       => 1,
            'reverse_scored' => 0,
            'dimension'      => 'general',
            'weight'         => 1,
            'options'        => array(),
        ) );
        $type    = $question['type'];
        $choice  = in_array( $type, array( 'single_choice', 'likert' ), true );
        $options = array_values( (array) $question['options'] );
        if ( $choice && ! $options ) {
            $options = array( array( 'label' => '', 'score' => 0 ), array( 'label' => '', 'score' => 0 ) );
        }
        ?>
        <div class="psy-repeater__row psy-question-row" data-psy-question>
            <div class="psy-repeater__row-head">
                <strong>سؤال</strong>
                <div class="psy-row-tools">
                    <button type="button" class="button-link psy-move-up" aria-label="انتقال به بالا">↑ بالا</button>
                    <button type="button" class="button-link psy-move-down" aria-label="انتقال به پایین">↓ پایین</button>
                    <button type="button" class="button-link-delete psy-remove-row" aria-label="حذف سؤال">حذف سؤال</button>
                </div>
            </div>

            <div class="psy-admin-grid psy-admin-grid--4">
                <label>
                    <span>نوع سؤال</span>
                    <select name="questions[<?php echo esc_attr( (string) $index ); ?>][type]" class="widefat" data-psy-question-type>
                        <option value="single_choice" <?php selected( $type, 'single_choice' ); ?>>چندگزینه‌ای (یک پاسخ)</option>
                        <option value="likert" <?php selected( $type, 'likert' ); ?>>مقیاس لیکرت</option>
                        <option value="short_text" <?php selected( $type, 'short_text' ); ?>>پاسخ کوتاه متنی</option>
                        <option value="long_text" <?php selected( $type, 'long_text' ); ?>>پاسخ بلند متنی</option>
                    </select>
                </label>
                <label>
                    <span>کلید سؤال (اختیاری)</span>
                    <input type="text" name="questions[<?php echo esc_attr( (string) $index ); ?>][question_key]" value="<?php echo esc_attr( $question['question_key'] ); ?>" class="widefat" dir="ltr" placeholder="q1">
                </label>
                <label>
                    <span>بُعد (کلید لاتین)</span>
                    <input type="text" name="questions[<?php echo esc_attr( (string) $index ); ?>][dimension]" value="<?php echo esc_attr( $question['dimension'] ); ?>" class="widefat" dir="ltr" placeholder="general">
                </label>
                <label>
                    <span>وزن سؤال</span>
                    <input type="number" name="questions[<?php echo esc_attr( (string) $index ); ?>][weight]" value="<?php echo esc_attr( (string) $question['weight'] ); ?>" min="0.1" step="0.1" class="widefat">
                </label>
            </div>

            <label class="psy-admin-field-full">
                <span>متن سؤال <b class="psy-required">*</b></span>
                <textarea name="questions[<?php echo esc_attr( (string) $index ); ?>][prompt]" rows="2" class="large-text" placeholder="متن سؤال را واضح و بدون جهت‌گیری بنویسید…"><?php echo esc_textarea( $question['prompt'] ); ?></textarea>
            </label>
            <label class="psy-admin-field-full">
                <span>راهنمای پاسخ (اختیاری)</span>
                <input type="text" name="questions[<?php echo esc_attr( (string) $index ); ?>][help_text]" value="<?php echo esc_attr( $question['help_text'] ); ?>" class="large-text" placeholder="مثلاً: نزدیک‌ترین گزینه را انتخاب کنید.">
            </label>

            <div class="psy-admin-checks">
                <label><input type="checkbox" name="questions[<?php echo esc_attr( (string) $index ); ?>][required]" value="1" <?php checked( ! empty( $question['required'] ) ); ?>> پاسخ به این سؤال الزامی است</label>
                <label><input type="checkbox" name="questions[<?php echo esc_attr( (string) $index ); ?>][reverse_scored]" value="1" <?php checked( ! empty( $question['reverse_scored'] ) ); ?>> امتیاز معکوس شود (فقط برای سؤال امتیازی)</label>
            </div>

            <div class="psy-question-options" data-psy-options-wrap <?php echo $choice ? '' : 'hidden'; ?>>
                <h4>گزینه‌ها و امتیاز هر گزینه</h4>
                <div class="psy-admin-repeater psy-admin-repeater--nested" data-psy-repeater="options" data-placeholder="__OIDX__" data-min="2" data-next-index="<?php echo esc_attr( (string) count( $options ) ); ?>">
                    <div class="psy-repeater__rows" data-psy-rows>
                        <?php foreach ( $options as $option_index => $option ) : ?>
                            <?php self::render_option_row( $index, $option_index, is_object( $option ) ? $option->label : ( $option['label'] ?? '' ), is_object( $option ) ? $option->score : ( $option['score'] ?? 0 ) ); ?>
                        <?php endforeach; ?>
                    </div>
                    <template data-psy-template="option-row">
                        <?php self::render_option_row( $index, '__OIDX__', '', 0 ); ?>
                    </template>
                    <p><button type="button" class="button button-small" data-psy-add-row="options">افزودن گزینه</button></p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render one option row.
     *
     * @param int|string $question_index Question index or placeholder.
     * @param int|string $option_index   Option index or placeholder.
     * @param string     $label          Label.
     * @param float|int  $score          Score.
     */
    public static function render_option_row( $question_index, $option_index, $label = '', $score = 0 ) {
        ?>
        <div class="psy-repeater__row psy-option-row">
            <label class="psy-option-label">
                <span>متن گزینه</span>
                <input type="text" name="questions[<?php echo esc_attr( (string) $question_index ); ?>][options][<?php echo esc_attr( (string) $option_index ); ?>][label]" value="<?php echo esc_attr( (string) $label ); ?>" class="widefat" placeholder="مثلاً: کاملاً موافقم">
            </label>
            <label class="psy-option-score">
                <span>امتیاز</span>
                <input type="number" name="questions[<?php echo esc_attr( (string) $question_index ); ?>][options][<?php echo esc_attr( (string) $option_index ); ?>][score]" value="<?php echo esc_attr( (string) $score ); ?>" step="0.01" class="widefat">
            </label>
            <button type="button" class="button-link-delete psy-remove-row" aria-label="حذف گزینه">حذف</button>
        </div>
        <?php
    }

    /**
     * Render a scoring band row.
     *
     * @param int|string $index Index or placeholder.
     * @param array      $band  Band data.
     */
    public static function render_band_row( $index, $band ) {
        $band = wp_parse_args( $band, array(
            'key'             => '',
            'label'           => '',
            'min'             => '',
            'max'             => '',
            'summary'         => '',
            'interpretation'  => '',
            'strengths'       => array(),
            'growth'          => array(),
            'relationship'    => array(),
            'patterns'        => array(),
            'exercises'       => array(),
            'recommendations' => array(),
            'product_ids'     => array(),
            'color'           => 'sage',
        ) );

        $lines = static function ( $value ) {
            if ( is_array( $value ) ) {
                return implode( "\n", array_map( 'strval', $value ) );
            }
            return (string) $value;
        };
        $exercise_lines = '';
        if ( ! empty( $band['exercises'] ) && is_array( $band['exercises'] ) ) {
            foreach ( $band['exercises'] as $exercise ) {
                if ( is_array( $exercise ) ) {
                    $exercise_lines .= trim( ( $exercise['title'] ?? '' ) . ' | ' . ( $exercise['description'] ?? '' ) ) . "\n";
                } elseif ( is_string( $exercise ) ) {
                    $exercise_lines .= $exercise . "\n";
                }
            }
        }
        $product_ids = is_array( $band['product_ids'] ) ? implode( '، ', $band['product_ids'] ) : (string) $band['product_ids'];
        $colors = array(
            'sage' => 'سبز مریم‌گلی',
            'clay' => 'خاکی گرم',
            'gold' => 'طلایی آرام',
            'ink'  => 'سبز تیره',
        );
        ?>
        <div class="psy-repeater__row psy-band-row">
            <div class="psy-repeater__row-head">
                <strong>سطح تفسیری</strong>
                <div class="psy-row-tools">
                    <button type="button" class="button-link psy-move-up" aria-label="انتقال به بالا">↑ بالا</button>
                    <button type="button" class="button-link psy-move-down" aria-label="انتقال به پایین">↓ پایین</button>
                    <button type="button" class="button-link-delete psy-remove-row" aria-label="حذف سطح">حذف سطح</button>
                </div>
            </div>

            <div class="psy-admin-grid psy-admin-grid--4">
                <label>
                    <span>کلید سطح (لاتین)</span>
                    <input type="text" name="bands[<?php echo esc_attr( (string) $index ); ?>][key]" value="<?php echo esc_attr( $band['key'] ); ?>" class="widefat" dir="ltr" placeholder="balanced">
                </label>
                <label>
                    <span>عنوان سطح <b class="psy-required">*</b></span>
                    <input type="text" name="bands[<?php echo esc_attr( (string) $index ); ?>][label]" value="<?php echo esc_attr( $band['label'] ); ?>" class="widefat" placeholder="مثلاً: در حال شکل‌گیری">
                </label>
                <label>
                    <span>حداقل بازه</span>
                    <input type="number" name="bands[<?php echo esc_attr( (string) $index ); ?>][min]" value="<?php echo esc_attr( (string) $band['min'] ); ?>" step="0.01" class="widefat">
                </label>
                <label>
                    <span>حداکثر بازه</span>
                    <input type="number" name="bands[<?php echo esc_attr( (string) $index ); ?>][max]" value="<?php echo esc_attr( (string) $band['max'] ); ?>" step="0.01" class="widefat">
                </label>
            </div>

            <div class="psy-admin-grid psy-admin-grid--2">
                <label>
                    <span>رنگ سطح</span>
                    <select name="bands[<?php echo esc_attr( (string) $index ); ?>][color]" class="widefat">
                        <?php foreach ( $colors as $value => $label ) : ?>
                            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $band['color'], $value ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>شناسه پکیج‌های آموزشی مرتبط (با ویرگول جدا کنید)</span>
                    <input type="text" name="bands[<?php echo esc_attr( (string) $index ); ?>][product_ids]" value="<?php echo esc_attr( $product_ids ); ?>" class="widefat" dir="ltr" placeholder="۱۲، ۱۵">
                    <small>شناسه عددی محصولات ووکامرس؛ در فهرست محصولات قابل مشاهده است. خالی بگذارید اگر پیشنهادی ندارید.</small>
                </label>
            </div>

            <label class="psy-admin-field-full">
                <span>خلاصه نتیجه (یک یا دو جمله)</span>
                <textarea name="bands[<?php echo esc_attr( (string) $index ); ?>][summary]" rows="2" class="large-text"><?php echo esc_textarea( $band['summary'] ); ?></textarea>
            </label>
            <label class="psy-admin-field-full">
                <span>تفسیر نتیجه</span>
                <textarea name="bands[<?php echo esc_attr( (string) $index ); ?>][interpretation]" rows="4" class="large-text" placeholder="تفسیر آموزشی این بازه را بنویسید؛ بدون تشخیص یا پیش‌بینی قطعی."><?php echo esc_textarea( $band['interpretation'] ); ?></textarea>
            </label>

            <div class="psy-admin-grid psy-admin-grid--2">
                <label>
                    <span>نقاط قوت (هر مورد یک خط)</span>
                    <textarea name="bands[<?php echo esc_attr( (string) $index ); ?>][strengths]" rows="4" class="large-text"><?php echo esc_textarea( $lines( $band['strengths'] ) ); ?></textarea>
                </label>
                <label>
                    <span>زمینه‌های نیازمند توجه (هر مورد یک خط)</span>
                    <textarea name="bands[<?php echo esc_attr( (string) $index ); ?>][growth]" rows="4" class="large-text"><?php echo esc_textarea( $lines( $band['growth'] ) ); ?></textarea>
                </label>
                <label>
                    <span>وضعیت ارتباطی و عاطفی (هر مورد یک خط)</span>
                    <textarea name="bands[<?php echo esc_attr( (string) $index ); ?>][relationship]" rows="3" class="large-text"><?php echo esc_textarea( $lines( $band['relationship'] ) ); ?></textarea>
                </label>
                <label>
                    <span>الگوهای رفتاری مرتبط (هر مورد یک خط)</span>
                    <textarea name="bands[<?php echo esc_attr( (string) $index ); ?>][patterns]" rows="3" class="large-text"><?php echo esc_textarea( $lines( $band['patterns'] ) ); ?></textarea>
                </label>
                <label>
                    <span>تمرین‌های پیشنهادی (هر خط: عنوان | توضیح)</span>
                    <textarea name="bands[<?php echo esc_attr( (string) $index ); ?>][exercises]" rows="4" class="large-text" placeholder="تنفس ۴-۶ | چهار ثانیه دم، شش ثانیه بازدم…"><?php echo esc_textarea( trim( $exercise_lines ) ); ?></textarea>
                </label>
                <label>
                    <span>راهکارهای پیشنهادی (هر مورد یک خط)</span>
                    <textarea name="bands[<?php echo esc_attr( (string) $index ); ?>][recommendations]" rows="4" class="large-text"><?php echo esc_textarea( $lines( $band['recommendations'] ) ); ?></textarea>
                </label>
            </div>
        </div>
        <?php
    }

    /**
     * Parse posted questions.
     *
     * @param mixed $raw Raw questions array.
     * @return array|WP_Error
     */
    public static function parse_questions( $raw ) {
        if ( ! is_array( $raw ) ) {
            return new WP_Error( 'psy_questions_invalid', 'ساختار سؤالات معتبر نیست.' );
        }

        $clean = array();
        foreach ( array_values( $raw ) as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $prompt = trim( sanitize_textarea_field( wp_unslash( $row['prompt'] ?? '' ) ) );
            $type   = sanitize_key( $row['type'] ?? 'single_choice' );
            if ( ! in_array( $type, PSY_Assessments_Repository::QUESTION_TYPES, true ) ) {
                $type = 'single_choice';
            }

            $raw_options  = isset( $row['options'] ) && is_array( $row['options'] ) ? $row['options'] : array();
            $options      = array();
            $has_option_text = false;
            foreach ( array_values( $raw_options ) as $oi => $option ) {
                if ( ! is_array( $option ) ) {
                    continue;
                }
                $label = trim( sanitize_text_field( wp_unslash( $option['label'] ?? '' ) ) );
                if ( '' === $label ) {
                    continue;
                }
                $has_option_text = true;
                $options[] = array(
                    'option_key' => sanitize_key( $option['option_key'] ?? '' ),
                    'label'      => $label,
                    'score'      => psy_to_float( $option['score'] ?? 0 ),
                );
            }

            if ( '' === $prompt ) {
                if ( $has_option_text ) {
                    return new WP_Error( 'psy_empty_prompt', 'برای سؤالی که گزینه دارد، متن سؤال را وارد کنید.' );
                }
                continue; // Skip completely empty rows.
            }

            $choice = in_array( $type, array( 'single_choice', 'likert' ), true );
            if ( $choice && count( $options ) < 2 ) {
                return new WP_Error( 'psy_not_enough_options', 'سؤال «' . $prompt . '» باید حداقل دو گزینه داشته باشد.' );
            }
            if ( ! $choice ) {
                $options = array();
            }

            $weight = psy_to_float( $row['weight'] ?? 1 );
            if ( $weight <= 0 ) {
                $weight = 1.0;
            }

            $clean[] = array(
                'question_key'   => sanitize_key( $row['question_key'] ?? '' ),
                'type'           => $type,
                'prompt'         => $prompt,
                'help_text'      => trim( sanitize_text_field( wp_unslash( $row['help_text'] ?? '' ) ) ),
                'required'       => ! empty( $row['required'] ) ? 1 : 0,
                'reverse_scored' => ! empty( $row['reverse_scored'] ) && $choice ? 1 : 0,
                'dimension'      => sanitize_key( $row['dimension'] ?? 'general' ) ?: 'general',
                'weight'         => $weight,
                'options'        => $options,
            );
        }

        if ( ! $clean ) {
            return new WP_Error( 'psy_no_questions', 'حداقل یک سؤال کامل وارد کنید.' );
        }
        return $clean;
    }

    /**
     * Parse posted scoring bands.
     *
     * @param mixed $raw Raw bands.
     * @return array|WP_Error
     */
    public static function parse_bands( $raw ) {
        if ( ! is_array( $raw ) ) {
            return array();
        }

        $bands = array();
        $seen  = array();
        foreach ( array_values( $raw ) as $i => $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $label   = trim( sanitize_text_field( wp_unslash( $row['label'] ?? '' ) ) );
            $key     = sanitize_key( $row['key'] ?? '' );
            $min_raw = trim( sanitize_text_field( wp_unslash( (string) ( $row['min'] ?? '' ) ) ) );
            $max_raw = trim( sanitize_text_field( wp_unslash( (string) ( $row['max'] ?? '' ) ) ) );
            $summary = trim( sanitize_textarea_field( wp_unslash( $row['summary'] ?? '' ) ) );
            $interp  = trim( sanitize_textarea_field( wp_unslash( $row['interpretation'] ?? '' ) ) );
            $strengths = trim( sanitize_textarea_field( wp_unslash( $row['strengths'] ?? '' ) ) );

            if ( '' === $label && '' === $min_raw && '' === $max_raw && '' === $summary && '' === $interp && '' === $strengths && '' === $key ) {
                continue;
            }
            if ( '' === $label ) {
                return new WP_Error( 'psy_band_label', 'برای هر سطح تفسیری، عنوان وارد کنید.' );
            }
            $min_num = psy_persian_digits_to_latin( str_replace( array( '٫', ',' ), array( '.', '' ), $min_raw ) );
            $max_num = psy_persian_digits_to_latin( str_replace( array( '٫', ',' ), array( '.', '' ), $max_raw ) );
            if ( ! is_numeric( $min_num ) || ! is_numeric( $max_num ) ) {
                return new WP_Error( 'psy_band_range', 'حداقل و حداکثر بازه سطح «' . $label . '» باید عددی باشند.' );
            }
            $min = (float) $min_num;
            $max = (float) $max_num;
            if ( $max < $min ) {
                return new WP_Error( 'psy_band_range', 'حداکثر بازه نمی‌تواند از حداقل آن کمتر باشد: ' . $label );
            }
            if ( '' === $key ) {
                $key = 'band-' . ( $i + 1 );
            }
            $base = $key;
            $n    = 2;
            while ( isset( $seen[ $key ] ) ) {
                $key = $base . '-' . $n;
                $n++;
            }
            $seen[ $key ] = true;

            $color = sanitize_key( $row['color'] ?? 'sage' );
            if ( ! in_array( $color, array( 'sage', 'clay', 'gold', 'ink' ), true ) ) {
                $color = 'sage';
            }

            $bands[] = array(
                'key'             => $key,
                'label'           => $label,
                'min'             => $min,
                'max'             => $max,
                'summary'         => $summary,
                'interpretation'  => $interp,
                'strengths'       => psy_parse_lines( sanitize_textarea_field( wp_unslash( $row['strengths'] ?? '' ) ) ),
                'growth'          => psy_parse_lines( sanitize_textarea_field( wp_unslash( $row['growth'] ?? '' ) ) ),
                'relationship'    => psy_parse_lines( sanitize_textarea_field( wp_unslash( $row['relationship'] ?? '' ) ) ),
                'patterns'        => psy_parse_lines( sanitize_textarea_field( wp_unslash( $row['patterns'] ?? '' ) ) ),
                'exercises'       => psy_parse_pairs( sanitize_textarea_field( wp_unslash( $row['exercises'] ?? '' ) ) ),
                'recommendations' => psy_parse_lines( sanitize_textarea_field( wp_unslash( $row['recommendations'] ?? '' ) ) ),
                'product_ids'     => psy_parse_id_list( sanitize_text_field( wp_unslash( $row['product_ids'] ?? '' ) ) ),
                'color'           => $color,
            );
        }

        return $bands;
    }

    /**
     * Parse the advanced JSON configuration.
     *
     * @param string $json Raw JSON.
     * @return array|WP_Error
     */
    public static function parse_advanced_json( $json ) {
        $json = trim( (string) $json );
        if ( '' === $json ) {
            return array();
        }
        $decoded = json_decode( $json, true );
        if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
            return new WP_Error( 'psy_advanced_json', 'ساختار JSON پیشرفته معتبر نیست: ' . json_last_error_msg() );
        }

        $allowed = array( 'dimensions', 'dimension_bands', 'report', 'couples' );
        $clean   = array();
        foreach ( $allowed as $key ) {
            if ( ! array_key_exists( $key, $decoded ) ) {
                continue;
            }
            if ( ! is_array( $decoded[ $key ] ) ) {
                return new WP_Error( 'psy_advanced_json', 'مقدار «' . $key . '» در JSON باید یک شیء یا آرایه باشد.' );
            }
            $clean[ $key ] = self::sanitize_config_tree( $decoded[ $key ] );
        }
        return $clean;
    }

    /**
     * Recursively sanitize configuration values while preserving numbers/bools.
     *
     * @param mixed $value Raw value.
     * @return mixed
     */
    private static function sanitize_config_tree( $value ) {
        if ( is_array( $value ) ) {
            $is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );
            $out     = array();
            foreach ( $value as $key => $item ) {
                if ( $is_list ) {
                    $out[] = self::sanitize_config_tree( $item );
                } else {
                    $clean_key = sanitize_key( (string) $key );
                    if ( '' === $clean_key ) {
                        continue;
                    }
                    $out[ $clean_key ] = self::sanitize_config_tree( $item );
                }
            }
            return $out;
        }
        if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || is_null( $value ) ) {
            return $value;
        }
        return sanitize_text_field( (string) $value );
    }
}

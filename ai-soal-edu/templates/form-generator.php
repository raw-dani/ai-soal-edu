<?php
/**
 * Form Generator Template
 *
 * @var array                 $atts       Shortcode attributes
 * @var AI_Soal_Edu_Shortcodes $shortcodes Shortcode controller
 */

if (!defined('ABSPATH')) {
    exit;
}

global $ai_soal_edu_shortcodes;
$shortcodes = isset($shortcodes) ? $shortcodes : (isset($ai_soal_edu_shortcodes) ? $ai_soal_edu_shortcodes : new AI_Soal_Edu_Shortcodes());

$selected_jenjang = $atts['jenjang'] ?? '';
$selected_kelas   = $atts['kelas'] ?? '';
$selected_mapel   = $atts['mapel'] ?? '';
$selected_tipe    = $atts['tipe'] ?? '';
$selected_mode    = $atts['mode'] ?? 'ujian';

$is_logged_in       = is_user_logged_in();
$max_soal_guest     = max(1, intval(get_option('ai_soal_edu_guest_max_soal', 5)));
$max_soal_member    = max(5, intval(get_option('ai_soal_edu_member_max_soal', 20)));
$max_soal_premium   = min(5, $max_soal_member);

$jenjang_options    = $shortcodes->get_jenjang_options();
$kelas_options      = $shortcodes->get_kelas_options($selected_jenjang);
$mapel_options      = $selected_jenjang !== '' ? $shortcodes->get_mapel_options($selected_jenjang, intval($selected_kelas)) : array();
$tipe_options       = $shortcodes->get_tipe_soal_options($selected_jenjang, intval($selected_kelas));
$difficulty_options = AI_Soal_Edu_Curriculum::get_difficulty_options();
$mode_options       = AI_Soal_Edu_Curriculum::get_quiz_mode_options();
$jumlah_options     = $shortcodes->get_jumlah_soal_options();

$default_jumlah = $is_logged_in ? min(10, $max_soal_member) : min(5, $max_soal_guest);
?>

<div class="ai-soal-edu-container">
    <div id="ai-soal-resume-banner" class="resume-banner" style="display: none;">
        <div class="resume-banner-text">
            <strong><?php echo AI_Soal_Edu_Icons::get('pin'); ?> <?php esc_html_e('Sesi kuis sebelumnya masih tersimpan', 'ai-soal-edu'); ?></strong>
            <span id="ai-soal-resume-meta"></span>
        </div>
        <div class="resume-banner-actions">
            <button type="button" class="btn-resume-quiz"><?php esc_html_e('Lanjutkan Kuis', 'ai-soal-edu'); ?></button>
            <button type="button" class="btn-discard-quiz"><?php esc_html_e('Abaikan', 'ai-soal-edu'); ?></button>
        </div>
    </div>

    <form class="ai-soal-edu-form" method="post">
        <div class="form-hero">
            <span class="form-hero-badge"><?php echo AI_Soal_Edu_Icons::get('sparkles'); ?> <?php esc_html_e('SIMULASI & LATIHAN INTERAKTIF', 'ai-soal-edu'); ?></span>
            <h2><?php echo AI_Soal_Edu_Icons::get('graduation-cap', 'ai-soal-icon-lg'); ?> <?php esc_html_e('Pintar Latihan Soal AI', 'ai-soal-edu'); ?></h2>
            <p class="form-hero-subtitle"><?php esc_html_e('Asah pemahamanmu dengan suasana ujian yang tenang, fokus, dan pembahasan lengkap.', 'ai-soal-edu'); ?></p>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="jenjang"><?php esc_html_e('Jenjang Pendidikan', 'ai-soal-edu'); ?> <span class="required-mark">*</span></label>
                <select id="jenjang" name="jenjang" required>
                    <option value=""><?php esc_html_e('Pilih Jenjang', 'ai-soal-edu'); ?></option>
                    <?php foreach ($jenjang_options as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($selected_jenjang, $key); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="kelas"><?php esc_html_e('Kelas', 'ai-soal-edu'); ?> <span class="required-mark">*</span></label>
                <select id="kelas" name="kelas" required>
                    <option value=""><?php esc_html_e('Pilih Kelas', 'ai-soal-edu'); ?></option>
                    <?php foreach ($kelas_options as $value => $label): ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected((string) $selected_kelas, (string) $value); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="mata_pelajaran"><?php esc_html_e('Mata Pelajaran', 'ai-soal-edu'); ?> <span class="required-mark">*</span></label>
                <select id="mata_pelajaran" name="mata_pelajaran" required>
                    <option value=""><?php esc_html_e('Pilih Mata Pelajaran', 'ai-soal-edu'); ?></option>
                    <?php foreach ($mapel_options as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($selected_mapel, $key); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tipe_soal"><?php esc_html_e('Tipe Soal', 'ai-soal-edu'); ?> <span class="required-mark">*</span></label>
                <select id="tipe_soal" name="tipe_soal" required>
                    <option value=""><?php esc_html_e('Pilih Tipe Soal', 'ai-soal-edu'); ?></option>
                    <?php foreach ($tipe_options as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($selected_tipe, $key); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tingkat_kesulitan"><?php esc_html_e('Tingkat Kesulitan', 'ai-soal-edu'); ?></label>
                <select id="tingkat_kesulitan" name="tingkat_kesulitan">
                    <?php foreach ($difficulty_options as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>">
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="mode_kuis"><?php esc_html_e('Mode Pengerjaan', 'ai-soal-edu'); ?></label>
                <select id="mode_kuis" name="mode">
                    <?php foreach ($mode_options as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($selected_mode, $key); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="topik"><?php esc_html_e('Topik / Bab (Opsional)', 'ai-soal-edu'); ?></label>
            <input type="text"
                   id="topik"
                   name="topik"
                   maxlength="150"
                   placeholder="<?php esc_attr_e('Contoh: Persamaan Kuadrat, Ekosistem, Teks Eksplanasi', 'ai-soal-edu'); ?>"
                   value="">
            <small><?php esc_html_e('Kosongkan untuk materi acak sesuai jenjang, kelas, dan mata pelajaran.', 'ai-soal-edu'); ?></small>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="jumlah_soal"><?php esc_html_e('Jumlah Soal', 'ai-soal-edu'); ?></label>
                <select id="jumlah_soal" name="jumlah_soal">
                    <?php foreach ($jumlah_options as $value => $label): ?>
                        <?php $is_disabled = (!$is_logged_in && $value > $max_soal_guest); ?>
                        <option value="<?php echo esc_attr($value); ?>"
                                <?php selected($value, $default_jumlah); ?>
                                <?php echo $is_disabled ? 'disabled' : ''; ?>>
                            <?php echo esc_html($label); ?>
                            <?php if ($is_disabled): ?>
                                (<?php esc_html_e('Login', 'ai-soal-edu'); ?>)
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$is_logged_in): ?>
                    <small class="guest-limit-note">
                        <?php
                        printf(
                            wp_kses_post(__('Guest maksimal %d soal. <a href="%s">Login / Daftar</a> untuk membuat hingga %d soal &amp; fitur AI Review.', 'ai-soal-edu')),
                            $max_soal_guest,
                            esc_url(wp_login_url(get_permalink())),
                            $max_soal_member
                        );
                        ?>
                    </small>
                <?php endif; ?>
            </div>

            <div class="form-group form-checkbox-group">
                <label class="checkbox-inline" for="shuffle_questions">
                    <input type="checkbox" id="shuffle_questions" name="shuffle_questions" value="1" checked>
                    <span><?php echo AI_Soal_Edu_Icons::get('shuffle'); ?> <?php esc_html_e('Acak urutan soal', 'ai-soal-edu'); ?></span>
                </label>
                <small><?php esc_html_e('Urutan soal diacak otomatis agar latihan lebih variatif.', 'ai-soal-edu'); ?></small>
            </div>
        </div>

        <div class="button-container">
            <div class="button-group">
                <button type="submit" class="btn-generate">
                    <span class="btn-icon"><?php echo AI_Soal_Edu_Icons::get('edit'); ?></span>
                    <span class="btn-label"><?php esc_html_e('Buat Soal', 'ai-soal-edu'); ?></span>
                </button>

                <button type="button"
                        class="btn-premium-ai-review <?php echo !$is_logged_in ? 'disabled' : ''; ?>"
                        id="btn-premium-ai-review"
                        <?php echo !$is_logged_in ? 'disabled' : ''; ?>>
                    <span class="btn-icon"><?php echo AI_Soal_Edu_Icons::get('bot'); ?></span>
                    <span class="btn-label"><?php esc_html_e('Generate + AI Review & Pembelajaran', 'ai-soal-edu'); ?></span>
                    <span class="premium-badge">MEMBER</span>
                </button>
            </div>

            <div class="premium-notice">
                <?php if (!$is_logged_in): ?>
                    <small><?php echo AI_Soal_Edu_Icons::get('lock'); ?> <strong><?php esc_html_e('Fitur AI Review', 'ai-soal-edu'); ?></strong> <?php esc_html_e('khusus pengguna login.', 'ai-soal-edu'); ?> <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>"><?php esc_html_e('Login sekarang', 'ai-soal-edu'); ?></a></small>
                <?php else: ?>
                    <small><?php echo AI_Soal_Edu_Icons::get('star'); ?> <strong><?php esc_html_e('AI Review & Pembelajaran:', 'ai-soal-edu'); ?></strong> <?php printf(esc_html__('Dapatkan panduan persiapan & analisis kesalahan personal setelah selesai (maks. %d soal).', 'ai-soal-edu'), $max_soal_premium); ?></small>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-info">
            <h4><?php echo AI_Soal_Edu_Icons::get('info'); ?> <?php esc_html_e('Informasi Kuis', 'ai-soal-edu'); ?></h4>
            <ul>
                <li><?php esc_html_e('Mendukung Pilihan Ganda, Benar/Salah, Menjodohkan, dan Pilihan Ganda Kompleks.', 'ai-soal-edu'); ?></li>
                <li><?php esc_html_e('Pilih Mode Ujian untuk simulasi berwaktu, atau Mode Latihan untuk langsung melihat pembahasan per soal.', 'ai-soal-edu'); ?></li>
                <li><?php esc_html_e('Pembahasan lengkap tersedia setelah pengerjaan selesai dan dapat dicetak.', 'ai-soal-edu'); ?></li>
            </ul>
        </div>
    </form>

    <?php $shortcodes->render_quiz_board_once(); ?>
</div>

<?php
/**
 * Form Generator Template
 *
 * @var array $atts Shortcode attributes
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $ai_soal_edu_shortcodes;
$shortcodes = isset($ai_soal_edu_shortcodes) ? $ai_soal_edu_shortcodes : new AI_Soal_Edu_Shortcodes();

// Get options
$jenjang_options = $shortcodes->get_jenjang_options();
$kelas_options = $shortcodes->get_kelas_options($atts['jenjang'] ?? '');
$mapel_options = $shortcodes->get_mapel_options($atts['jenjang'] ?? '', intval($atts['kelas'] ?? 0));
$jumlah_options = $shortcodes->get_jumlah_soal_options();

// Pre-selected values
$selected_jenjang = $atts['jenjang'] ?? '';
$selected_kelas = $atts['kelas'] ?? '';
$selected_mapel = $atts['mapel'] ?? '';

?>

<div class="ai-soal-edu-container">
    <form class="ai-soal-edu-form" method="post">
        <h2><?php _e('Pintar Latihan Soal', 'ai-soal-edu'); ?></h2>

        <div class="form-group">
            <label for="jenjang"><?php _e('Jenjang Pendidikan', 'ai-soal-edu'); ?> <span style="color: red;">*</span></label>
            <select id="jenjang" name="jenjang" required>
                <option value=""><?php _e('Pilih Jenjang', 'ai-soal-edu'); ?></option>
                <?php foreach ($jenjang_options as $key => $label): ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($selected_jenjang, $key); ?>>
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="kelas"><?php _e('Kelas', 'ai-soal-edu'); ?> <span style="color: red;">*</span></label>
            <select id="kelas" name="kelas" required>
                <option value=""><?php _e('Pilih Kelas', 'ai-soal-edu'); ?></option>
                <?php if (!empty($kelas_options)): ?>
                    <?php foreach ($kelas_options as $value => $label): ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($selected_kelas, $value); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <small><?php _e('Pilih kelas untuk tingkat kesulitan soal yang sesuai.', 'ai-soal-edu'); ?></small>
        </div>

        <div class="form-group">
            <label for="mata_pelajaran"><?php _e('Mata Pelajaran', 'ai-soal-edu'); ?> <span style="color: red;">*</span></label>
            <select id="mata_pelajaran" name="mata_pelajaran" required>
                <option value=""><?php _e('Pilih Mata Pelajaran', 'ai-soal-edu'); ?></option>
                <?php if (!empty($selected_jenjang) && !empty($mapel_options)): ?>
                    <?php foreach ($mapel_options as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($selected_mapel, $key); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="tipe_soal"><?php _e('Tipe Soal', 'ai-soal-edu'); ?> <span style="color: red;">*</span></label>
            <select id="tipe_soal" name="tipe_soal" required>
                <option value=""><?php _e('Pilih Tipe Soal', 'ai-soal-edu'); ?></option>
                <?php
                $jenjang = $atts['jenjang'] ?? '';
                $kelas = intval($atts['kelas'] ?? 0);
                $tipe_options = $shortcodes->get_tipe_soal_options($jenjang, $kelas);

                foreach ($tipe_options as $key => $label): ?>
                    <option value="<?php echo esc_attr($key); ?>">
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small><?php _e('Tipe soal disesuaikan dengan jenjang dan kelas.', 'ai-soal-edu'); ?></small>
        </div>

        <div class="form-group">
            <label for="topik"><?php _e('Topik/Bab (Opsional)', 'ai-soal-edu'); ?></label>
            <input type="text"
                   id="topik"
                   name="topik"
                   placeholder="<?php esc_attr_e('Contoh: Aljabar Linear, Hukum Newton, dll.', 'ai-soal-edu'); ?>"
                   value="">
            <small><?php _e('Biarkan kosong untuk topik acak sesuai mata pelajaran.', 'ai-soal-edu'); ?></small>
        </div>

        <?php
        $is_logged_in = is_user_logged_in();
        $max_soal_guest = 5;
        ?>

        <div class="form-group">
            <label for="jumlah_soal"><?php _e('Jumlah Soal', 'ai-soal-edu'); ?></label>
            <select id="jumlah_soal" name="jumlah_soal">
                <?php foreach ($jumlah_options as $value => $label): ?>
                    <?php
                    $is_disabled = (!$is_logged_in && $value > $max_soal_guest) ? 'disabled' : '';
                    $selected = (!$is_logged_in && $value > $max_soal_guest) ? '' : selected($value, 10, false);
                    ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php echo $selected; ?> <?php echo $is_disabled; ?>>
                        <?php echo esc_html($label); ?>
                        <?php if (!$is_logged_in && $value > $max_soal_guest): ?>
                            (Premium)
                        <?php endif; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!$is_logged_in): ?>
                <small style="color: #e74c3c; font-weight: bold;">
                    <?php printf(__('Pengguna guest hanya bisa generate maksimal %d soal. <a href="%s">Daftar/Login</a> untuk akses penuh.', 'ai-soal-edu'), $max_soal_guest, wp_login_url()); ?>
                </small>
            <?php endif; ?>
        </div>

        <div class="button-container">
            <div class="button-group">
                <button type="submit" class="btn-generate">
                    <span class="btn-icon">📝</span>
                    <?php _e('Buat Soal', 'ai-soal-edu'); ?>
                </button>

                <button type="button" class="btn-premium-ai-review <?php echo !$is_logged_in ? 'disabled' : ''; ?>" id="btn-premium-ai-review" <?php echo !$is_logged_in ? 'disabled' : ''; ?>>
                    <span class="btn-icon">🤖</span>
                    <?php _e('Generate + AI Review & Pembelajaran', 'ai-soal-edu'); ?>
                    <span class="premium-badge">PREMIUM</span>
                </button>
            </div>

            <?php if (!$is_logged_in): ?>
                <div class="premium-notice">
                    <small>🔒 <strong>Fitur Premium</strong> hanya untuk member terdaftar. <a href="<?php echo wp_login_url(); ?>" style="color: #f5576c;">Login sekarang</a> untuk akses penuh!</small>
                </div>
            <?php else: ?>
                <div class="premium-notice">
                    <small>⭐ <strong>Fitur Premium</strong>: Generate soal + AI Review pembelajaran (max 5 soal)</small>
                </div>
            <?php endif; ?>
        </div>

        <div class="form-info" style="margin-top: 20px; padding: 15px; background: #e8f4f8; border-radius: 6px; border-left: 4px solid #3498db;">
            <h4 style="margin-top: 0; color: #2c3e50;"><?php _e('Informasi:', 'ai-soal-edu'); ?></h4>
            <ul style="margin: 0; padding-left: 20px; color: #34495e;">
                <li><?php _e('Soal akan di-generate secara otomatis menggunakan AI.', 'ai-soal-edu'); ?></li>
                <li><?php _e('Proses generate mungkin memakan waktu beberapa detik.', 'ai-soal-edu'); ?></li>
                <li><?php _e('Pastikan koneksi internet stabil.', 'ai-soal-edu'); ?></li>
                <li><?php _e('Soal akan disesuaikan dengan kurikulum jenjang yang dipilih.', 'ai-soal-edu'); ?></li>
                <?php if (!$is_logged_in): ?>
                    <li style="color: #e74c3c; font-weight: bold;"><?php printf(__('Pengguna guest dibatasi maksimal %d soal. <a href="%s" style="color: #e74c3c;">Daftar sekarang</a> untuk akses penuh!', 'ai-soal-edu'), $max_soal_guest, wp_registration_url()); ?></li>
                <?php else: ?>
                    <li style="color: #27ae60; font-weight: bold;"><?php _e('✅ Anda sudah login - nikmati akses penuh tanpa batas!', 'ai-soal-edu'); ?></li>
                <?php endif; ?>
            </ul>
        </div>
    </form>
</div>

<script type="text/javascript">
/**
 * Initialize form enhancements when DOM is ready
 */
document.addEventListener('DOMContentLoaded', function() {
    // Add any client-side enhancements here if needed
    console.log('AI Soal Edu form initialized');
});
</script>
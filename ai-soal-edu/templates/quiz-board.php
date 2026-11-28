<?php
/**
 * Quiz Board Shell Template
 * Rendered hidden inside form-generator / quiz-history container and hydrated dynamically by app.js.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="quiz-workspace" id="ai-soal-quiz-workspace" style="display: none;">
    <div class="quiz-container" data-session-id="">
        <div class="quiz-header">
            <div class="quiz-header-top">
                <h3 id="quiz-title"><?php esc_html_e('Ujian & Latihan', 'ai-soal-edu'); ?></h3>
                <div class="quiz-meta-badges" id="quiz-meta-badges"></div>
            </div>

            <div class="quiz-header-controls">
                <div class="exam-font-controls" role="group" aria-label="<?php esc_attr_e('Ukuran Teks Soal', 'ai-soal-edu'); ?>">
                    <button type="button" class="btn-font-size" data-size="sm" title="<?php esc_attr_e('Teks Kecil', 'ai-soal-edu'); ?>">A-</button>
                    <button type="button" class="btn-font-size is-active" data-size="md" title="<?php esc_attr_e('Teks Normal', 'ai-soal-edu'); ?>">A</button>
                    <button type="button" class="btn-font-size" data-size="lg" title="<?php esc_attr_e('Teks Besar', 'ai-soal-edu'); ?>">A+</button>
                </div>

                <button type="button" class="btn-focus-toggle" id="btn-toggle-focus" aria-pressed="false" title="<?php esc_attr_e('Masuk ke tampilan bebas gangguan untuk konsentrasi penuh', 'ai-soal-edu'); ?>">
                    <?php echo AI_Soal_Edu_Icons::get('target'); ?> <?php esc_html_e('Mode Fokus', 'ai-soal-edu'); ?>
                </button>

                <div class="timer" id="quiz-timer" aria-live="off"><?php echo AI_Soal_Edu_Icons::get('clock'); ?> <span id="quiz-timer-text"><?php esc_html_e('Waktu: --:--', 'ai-soal-edu'); ?></span></div>
            </div>
        </div>

        <div class="quiz-banner-alert" id="quiz-banner-alert" style="display: none;" role="status" aria-live="polite"></div>

        <div class="quiz-progress-bar-wrap">
            <div class="quiz-progress-track">
                <div class="quiz-progress-fill" id="quiz-progress-fill" style="width: 0%;"></div>
            </div>
            <div class="quiz-progress-summary" id="quiz-progress-summary">0 / 0 terjawab</div>
        </div>

        <div class="quiz-motivation-strip" id="quiz-motivation-strip" aria-live="polite">
            <?php echo AI_Soal_Edu_Icons::get('sparkles', 'ai-soal-icon-accent'); ?>
            <span id="quiz-motivation-text"><?php esc_html_e('Tarik napas dalam, baca setiap soal dengan teliti. Kamu pasti bisa!', 'ai-soal-edu'); ?></span>
        </div>

        <div class="quiz-layout">
            <div class="quiz-main">
                <div class="question-container font-size-md" id="quiz-question-container"></div>

                <div class="quiz-navigation">
                    <button type="button" class="btn-nav btn-prev" disabled>
                        <?php echo AI_Soal_Edu_Icons::get('arrow-left'); ?> <?php esc_html_e('Sebelumnya', 'ai-soal-edu'); ?>
                    </button>

                    <div class="quiz-center-actions">
                        <button type="button" class="btn-nav btn-flag-question" id="btn-flag-question" title="<?php esc_attr_e('Tandai soal ini untuk ditinjau ulang (Pintasan: F)', 'ai-soal-edu'); ?>">
                            <?php echo AI_Soal_Edu_Icons::get('flag'); ?> <?php esc_html_e('Ragu-ragu', 'ai-soal-edu'); ?>
                        </button>
                        <button type="button" class="btn-nav btn-check-practice" id="btn-check-practice" style="display: none;">
                            <?php echo AI_Soal_Edu_Icons::get('search'); ?> <?php esc_html_e('Periksa Jawaban', 'ai-soal-edu'); ?>
                        </button>
                    </div>

                    <div class="quiz-progress">
                        <?php esc_html_e('Soal', 'ai-soal-edu'); ?> <span id="current-question">1</span> / <span id="total-questions">1</span>
                    </div>

                    <button type="button" class="btn-nav btn-next">
                        <?php esc_html_e('Selanjutnya', 'ai-soal-edu'); ?> <?php echo AI_Soal_Edu_Icons::get('arrow-right'); ?>
                    </button>

                    <button type="button" class="btn-nav btn-submit btn-submit-quiz" style="display: none;">
                        <?php echo AI_Soal_Edu_Icons::get('check-circle'); ?> <?php esc_html_e('Selesai', 'ai-soal-edu'); ?>
                    </button>
                </div>

                <div class="exam-shortcuts-hint">
                    <?php echo AI_Soal_Edu_Icons::get('keyboard'); ?>
                    <span>
                        <?php esc_html_e('Pintasan Fokus:', 'ai-soal-edu'); ?>
                        <kbd>A</kbd>–<kbd>D</kbd> <?php esc_html_e('pilih jawaban', 'ai-soal-edu'); ?> &bull;
                        <kbd><?php echo AI_Soal_Edu_Icons::get('arrow-left', 'ai-soal-icon-xs'); ?></kbd>
                        <kbd><?php echo AI_Soal_Edu_Icons::get('arrow-right', 'ai-soal-icon-xs'); ?></kbd> <?php esc_html_e('pindah soal', 'ai-soal-edu'); ?> &bull;
                        <kbd>F</kbd> <?php esc_html_e('ragu-ragu', 'ai-soal-edu'); ?> &bull;
                        <kbd>Esc</kbd> <?php esc_html_e('keluar Mode Fokus', 'ai-soal-edu'); ?>
                    </span>
                </div>
            </div>

            <aside class="quiz-sidebar" aria-label="<?php esc_attr_e('Navigasi Nomor Soal', 'ai-soal-edu'); ?>">
                <h4><?php echo AI_Soal_Edu_Icons::get('compass'); ?> <?php esc_html_e('Peta Soal', 'ai-soal-edu'); ?></h4>
                <div class="sidebar-quick-stats">
                    <span class="sq-item is-ans"><strong id="stat-answered">0</strong> <?php esc_html_e('Dijawab', 'ai-soal-edu'); ?></span>
                    <span class="sq-item is-flag"><strong id="stat-flagged">0</strong> <?php esc_html_e('Ragu', 'ai-soal-edu'); ?></span>
                    <span class="sq-item is-rem"><strong id="stat-remaining">0</strong> <?php esc_html_e('Sisa', 'ai-soal-edu'); ?></span>
                </div>
                <div class="question-navigator-grid" id="question-navigator-grid"></div>
                <div class="navigator-legend">
                    <span><i class="legend-dot answered"></i> <?php esc_html_e('Sudah Dijawab', 'ai-soal-edu'); ?></span>
                    <span><i class="legend-dot flagged"></i> <?php esc_html_e('Ragu-ragu', 'ai-soal-edu'); ?></span>
                    <span><i class="legend-dot empty"></i> <?php esc_html_e('Belum Dijawab', 'ai-soal-edu'); ?></span>
                </div>
                <button type="button" class="btn-nav btn-submit btn-submit-sidebar" id="btn-submit-sidebar">
                    <?php echo AI_Soal_Edu_Icons::get('check-circle'); ?> <?php esc_html_e('Kumpulkan Jawaban', 'ai-soal-edu'); ?>
                </button>
            </aside>
        </div>
    </div>

    <div class="quiz-instructions" id="quiz-instructions-box">
        <h4><?php echo AI_Soal_Edu_Icons::get('pin'); ?> <?php esc_html_e('Petunjuk Konsentrasi & Pengerjaan:', 'ai-soal-edu'); ?></h4>
        <ul id="quiz-instructions-list">
            <li><?php esc_html_e('Aktifkan "Mode Fokus" di pojok kanan atas untuk tampilan bebas gangguan seperti ruang ujian CBT.', 'ai-soal-edu'); ?></li>
            <li><?php esc_html_e('Gunakan tombol "Ragu-ragu" untuk menandai soal yang ingin dicek ulang sebelum dikumpulkan.', 'ai-soal-edu'); ?></li>
            <li><?php esc_html_e('Progres jawaban tersimpan otomatis di browser selama sesi berlangsung.', 'ai-soal-edu'); ?></li>
            <li><?php esc_html_e('Setelah selesai, lihat skor, evaluasi khusus soal yang salah, dan kerjakan ulang bagian yang belum tepat.', 'ai-soal-edu'); ?></li>
        </ul>
    </div>
</div>

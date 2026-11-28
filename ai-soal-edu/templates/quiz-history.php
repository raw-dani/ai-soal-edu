<?php
/**
 * Quiz History Template for [riwayat_kuis]
 *
 * @var bool  $is_logged_in
 * @var array $results
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="ai-soal-edu-container ai-soal-history-container">
    <div class="history-card">
        <div class="history-header">
            <h2><?php echo AI_Soal_Edu_Icons::get('history', 'ai-soal-icon-lg'); ?> <?php esc_html_e('Riwayat Latihan & Ujian Saya', 'ai-soal-edu'); ?></h2>
        </div>

        <?php if (!$is_logged_in): ?>
            <div class="history-empty">
                <p><?php esc_html_e('Silakan login terlebih dahulu untuk melihat riwayat skor dan pembahasan kuis Anda.', 'ai-soal-edu'); ?></p>
                <a class="btn-generate history-login-btn" href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">
                    <?php esc_html_e('Login Sekarang', 'ai-soal-edu'); ?>
                </a>
            </div>
        <?php elseif (empty($results)): ?>
            <div class="history-empty">
                <p><?php esc_html_e('Anda belum memiliki riwayat kuis. Yuk mulai kerjakan latihan soal sekarang!', 'ai-soal-edu'); ?></p>
            </div>
        <?php else: ?>
            <?php
            $total_attempts = count($results);
            $scores = array_map(function ($r) {
                return intval($r['skor']);
            }, $results);
            $avg_score = $total_attempts > 0 ? round(array_sum($scores) / $total_attempts, 1) : 0;
            $best_score = $total_attempts > 0 ? max($scores) : 0;
            ?>
            <div class="history-stats-strip">
                <div class="history-stat-box">
                    <span class="stat-label"><?php esc_html_e('Total Kuis', 'ai-soal-edu'); ?></span>
                    <strong class="stat-val"><?php echo esc_html($total_attempts); ?></strong>
                </div>
                <div class="history-stat-box">
                    <span class="stat-label"><?php esc_html_e('Rata-rata Skor', 'ai-soal-edu'); ?></span>
                    <strong class="stat-val"><?php echo esc_html($avg_score); ?>/100</strong>
                </div>
                <div class="history-stat-box">
                    <span class="stat-label"><?php esc_html_e('Skor Tertinggi', 'ai-soal-edu'); ?></span>
                    <strong class="stat-val"><?php echo esc_html($best_score); ?>/100</strong>
                </div>
            </div>

            <div class="history-table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Tanggal', 'ai-soal-edu'); ?></th>
                            <th><?php esc_html_e('Jenjang & Mapel', 'ai-soal-edu'); ?></th>
                            <th><?php esc_html_e('Tipe', 'ai-soal-edu'); ?></th>
                            <th><?php esc_html_e('Skor', 'ai-soal-edu'); ?></th>
                            <th><?php esc_html_e('Evaluasi', 'ai-soal-edu'); ?></th>
                            <th><?php esc_html_e('Aksi', 'ai-soal-edu'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $row): ?>
                            <?php
                            $p = $row['parameter_data'];
                            $mapel_label = AI_Soal_Edu_Curriculum::get_mapel_label($p['mata_pelajaran'], $p['jenjang'], $p['kelas']);
                            $skor = intval($row['skor']);
                            $total_soal = intval($row['total_soal']);
                            $benar_count = intval($row['benar_count']);
                            $perlu_review = max(0, $total_soal - $benar_count);
                            $score_class = $skor >= 80 ? 'badge-high' : ($skor >= 60 ? 'badge-mid' : 'badge-low');
                            ?>
                            <tr>
                                <td>
                                    <?php echo esc_html(date_i18n('d M Y H:i', strtotime($row['completed_at']))); ?>
                                </td>
                                <td>
                                    <strong><?php echo esc_html($p['jenjang'] . ' Kelas ' . $p['kelas']); ?></strong> — <?php echo esc_html($mapel_label); ?>
                                    <?php if (!empty($p['topik'])): ?>
                                        <br><small class="history-topic"><?php echo esc_html($p['topik']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html(AI_Soal_Edu_Curriculum::get_tipe_soal_label($p['tipe_soal'])); ?></td>
                                <td>
                                    <span class="score-badge <?php echo esc_attr($score_class); ?>">
                                        <?php echo esc_html($skor); ?>/100
                                    </span>
                                </td>
                                <td>
                                    <?php if ($total_soal > 0 && $perlu_review > 0): ?>
                                        <span class="history-review-pill needs-study">
                                            <?php printf(esc_html__('%d perlu dipelajari', 'ai-soal-edu'), $perlu_review); ?>
                                        </span>
                                    <?php elseif ($total_soal > 0): ?>
                                        <span class="history-review-pill all-good"><?php echo AI_Soal_Edu_Icons::get('check', 'ai-soal-icon-xs'); ?> <?php esc_html_e('Sempurna', 'ai-soal-edu'); ?></span>
                                    <?php else: ?>
                                        <span>-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button"
                                            class="btn-view-history-detail"
                                            data-result-id="<?php echo esc_attr($row['id']); ?>">
                                        <?php echo AI_Soal_Edu_Icons::get('book-open'); ?> <?php esc_html_e('Evaluasi &amp; Pembahasan', 'ai-soal-edu'); ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php
    global $ai_soal_edu_shortcodes;
    $sc = isset($shortcodes) ? $shortcodes : $ai_soal_edu_shortcodes;
    if ($sc) {
        $sc->render_quiz_board_once();
    }
    ?>
</div>

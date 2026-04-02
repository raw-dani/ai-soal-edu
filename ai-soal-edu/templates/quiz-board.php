<?php
/**
 * Quiz Board Template
 *
 * @var array $questions Array of question data
 * @var int $session_id Quiz session ID
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Validate required variables
if (!isset($questions) || !is_array($questions)) {
    echo '<p>' . __('Error: Questions data not available.', 'ai-soal-edu') . '</p>';
    return;
}

if (!isset($session_id) || !is_numeric($session_id)) {
    echo '<p>' . __('Error: Session ID not available.', 'ai-soal-edu') . '</p>';
    return;
}

$total_questions = count($questions);

?>

<div class="quiz-container" data-session-id="<?php echo esc_attr($session_id); ?>">
    <div class="quiz-header">
        <h3><?php printf(__('Kuis - %d Soal', 'ai-soal-edu'), $total_questions); ?></h3>
        <div class="timer">Waktu: 30:00</div>
    </div>

    <div class="question-container">
        <?php foreach ($questions as $index => $question): ?>
            <?php
            $question_number = $index + 1;
            $is_first = ($index === 0);
            $is_last = ($index === $total_questions - 1);
            ?>
            <div class="question <?php echo $is_first ? 'active' : ''; ?>" id="question-<?php echo $question_number; ?>" style="display: <?php echo $is_first ? 'block' : 'none'; ?>;">
                <div class="question-number">
                    <?php printf(__('Soal %d dari %d', 'ai-soal-edu'), $question_number, $total_questions); ?>
                </div>

                <div class="question-text">
                    <?php echo wp_kses_post($question['question']); ?>
                </div>

                <ul class="options">
                    <?php
                    $option_keys = array_keys($question['options']);
                    sort($option_keys); // Ensure consistent order

                    foreach ($option_keys as $option_key):
                        $option_text = $question['options'][$option_key];
                    ?>
                        <li class="option">
                            <label>
                                <input type="radio"
                                       name="question_<?php echo $question_number; ?>"
                                       value="<?php echo esc_attr($option_key); ?>"
                                       data-question-id="<?php echo $question_number; ?>">
                                <span class="option-text">
                                    <strong><?php echo esc_html($option_key); ?>.</strong> <?php echo wp_kses_post($option_text); ?>
                                </span>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if (isset($question['explanation'])): ?>
                    <div class="explanation" style="display: none; margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #28a745;">
                        <strong><?php _e('Pembahasan:', 'ai-soal-edu'); ?></strong><br>
                        <?php echo wp_kses_post($question['explanation']); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="quiz-navigation">
        <button type="button" class="btn-nav btn-prev" disabled>
            <?php _e('Sebelumnya', 'ai-soal-edu'); ?>
        </button>

        <div class="quiz-progress">
            <span id="current-question">1</span> / <?php echo $total_questions; ?>
        </div>

        <button type="button" class="btn-nav btn-next">
            <?php _e('Selanjutnya', 'ai-soal-edu'); ?>
        </button>

        <button type="button" class="btn-nav btn-submit-quiz" style="display: none;">
            <?php _e('Selesai', 'ai-soal-edu'); ?>
        </button>
    </div>
</div>

<!-- Quiz Instructions -->
<div class="quiz-instructions" style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 6px;">
    <h4 style="margin-top: 0; color: #856404;"><?php _e('Petunjuk:', 'ai-soal-edu'); ?></h4>
    <ul style="margin: 0; padding-left: 20px; color: #856404;">
        <li><?php _e('Pilih satu jawaban yang paling benar untuk setiap soal.', 'ai-soal-edu'); ?></li>
        <li><?php _e('Gunakan tombol Navigasi untuk berpindah antar soal.', 'ai-soal-edu'); ?></li>
        <li><?php _e('Waktu akan berjalan terus, pastikan untuk menyelesaikan dalam batas waktu.', 'ai-soal-edu'); ?></li>
        <li><?php _e('Klik "Selesai" untuk mengakhiri kuis dan melihat hasil.', 'ai-soal-edu'); ?></li>
        <li><?php _e('Skor akan dihitung otomatis setelah kuis selesai.', 'ai-soal-edu'); ?></li>
    </ul>
</div>

<script type="text/javascript">
/**
 * Initialize quiz when DOM is ready
 */
document.addEventListener('DOMContentLoaded', function() {
    // Quiz will be initialized by the main JavaScript file
    console.log('Quiz board template loaded for session: <?php echo $session_id; ?>');
});
</script>
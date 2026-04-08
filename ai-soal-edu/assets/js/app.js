/**
 * AI Soal Edu Frontend JavaScript
 */

(function($) {
    'use strict';

    class AISoalEdu {
        constructor() {
            this.quizData = null;
            this.currentQuestionIndex = 0;
            this.userAnswers = {};
            this.timer = null;
            this.timeLeft = 0;
            this.sessionId = null;
            this.isSubmitting = false;
            this.isLoggedIn = ai_soal_edu_ajax.is_logged_in || false;
            this.maxSoalGuest = ai_soal_edu_ajax.max_soal_guest || 5;

            this.init();
        }

        init() {
            this.bindEvents();
        }

        bindEvents() {
            // Form submission
            $(document).on('submit', '.ai-soal-edu-form', this.handleFormSubmit.bind(this));

            // Premium AI Review button
            $(document).on('click', '#btn-premium-ai-review', this.handlePremiumAIReview.bind(this));

            // Jenjang change to update kelas and mata pelajaran options
            $(document).on('change', '#jenjang', this.handleJenjangChange.bind(this));

            // Kelas change to update mata pelajaran options
            $(document).on('change', '#kelas', this.handleKelasChange.bind(this));

            // Quiz navigation
            $(document).on('click', '.btn-prev', this.goToPreviousQuestion.bind(this));
            $(document).on('click', '.btn-next', this.goToNextQuestion.bind(this));
            $(document).on('click', '.btn-submit-quiz', this.handleQuizSubmit.bind(this));

            // Modal close
            $(document).on('click', '.btn-close-modal', this.closeModal.bind(this));
            $(document).on('click', '.modal', this.handleModalClick.bind(this));

            // Keyboard navigation
            $(document).on('keydown', this.handleKeydown.bind(this));
        }

        handleFormSubmit(e) {
            e.preventDefault();

            const $form = $(e.target);
            const $submitBtn = $form.find('.btn-generate');

            // Prevent double submission
            if ($submitBtn.prop('disabled')) {
                return;
            }

            // Validate form
            if (!this.validateForm($form)) {
                return;
            }

            // Disable button and show loading
            $submitBtn.prop('disabled', true).html('<span class="loading"></span>' + ai_soal_edu_ajax.strings.generating);

            // Collect form data
            const formData = {
                action: 'generate_soal',
                nonce: ai_soal_edu_ajax.nonce,
                jenjang: $form.find('#jenjang').val(),
                kelas: $form.find('#kelas').val(),
                mata_pelajaran: $form.find('#mata_pelajaran').val(),
                tipe_soal: $form.find('#tipe_soal').val(),
                topik: $form.find('#topik').val(),
                jumlah_soal: $form.find('#jumlah_soal').val()
            };

            // Send AJAX request
            $.ajax({
                url: ai_soal_edu_ajax.ajax_url,
                type: 'POST',
                data: formData,
                success: this.handleGenerateSuccess.bind(this),
                error: this.handleAjaxError.bind(this, $submitBtn),
                complete: function() {
                    // Re-enable button
                    $submitBtn.prop('disabled', false).text(ai_soal_edu_ajax.strings.submit || 'Buat Soal');
                }
            });
        }

        handlePremiumAIReview(e) {
            e.preventDefault();

            const $button = $(e.target).closest('#btn-premium-ai-review');
            const $form = $('.ai-soal-edu-form');

            // Prevent double submission
            if ($button.prop('disabled') || $button.hasClass('disabled')) {
                return;
            }

            // Check if user is logged in
            if (!this.isLoggedIn) {
                alert('🔒 Fitur AI Review & Pembelajaran hanya tersedia untuk pengguna yang sudah login. Silakan login terlebih dahulu.');
                return;
            }

            // Validate form for premium
            if (!this.validateForm($form, true)) {
                return;
            }

            // Validate premium limit (max 5 soal)
            const jumlahSoal = parseInt($form.find('#jumlah_soal').val());
            const maxPremiumSoal = 5;
            if (jumlahSoal > maxPremiumSoal) {
                alert(`⭐ Fitur Premium dibatasi maksimal ${maxPremiumSoal} soal. Silakan pilih jumlah soal 5 atau kurang.`);
                return;
            }

            // Disable button and show loading
            $button.prop('disabled', true).addClass('loading').html('<span class="btn-icon">🤖</span>Memproses AI Review...');

            // Collect form data
            const formData = {
                action: 'generate_soal_ai_review',
                nonce: ai_soal_edu_ajax.nonce,
                jenjang: $form.find('#jenjang').val(),
                kelas: $form.find('#kelas').val(),
                mata_pelajaran: $form.find('#mata_pelajaran').val(),
                topik: $form.find('#topik').val(),
                jumlah_soal: jumlahSoal
            };

            // Send AJAX request
            $.ajax({
                url: ai_soal_edu_ajax.ajax_url,
                type: 'POST',
                data: formData,
                success: this.handlePremiumGenerateSuccess.bind(this),
                error: this.handlePremiumAjaxError.bind(this, $button),
                complete: function() {
                    // Re-enable button
                    $button.prop('disabled', false).removeClass('loading').html('<span class="btn-icon">🤖</span>Generate + AI Review & Pembelajaran<span class="premium-badge">PREMIUM</span>');
                }
            });
        }

        validateForm($form, isPremium = false) {
            const jenjang = $form.find('#jenjang').val();
            const kelas = $form.find('#kelas').val();
            const mataPelajaran = $form.find('#mata_pelajaran').val();
            const tipeSoal = $form.find('#tipe_soal').val();
            const jumlahSoal = parseInt($form.find('#jumlah_soal').val());

            if (!jenjang || !kelas || !mataPelajaran || !tipeSoal) {
                alert(ai_soal_edu_ajax.strings.error || 'Mohon lengkapi semua field yang diperlukan.');
                return false;
            }

            // Check guest limit for regular generate
            if (!isPremium && !this.isLoggedIn && jumlahSoal > this.maxSoalGuest) {
                alert(`Pengguna guest hanya bisa generate maksimal ${this.maxSoalGuest} soal. Silakan daftar/login untuk akses penuh.`);
                return false;
            }

            // Check premium limit (max 5 soal)
            if (isPremium && jumlahSoal > 5) {
                alert(`⭐ Fitur Premium dibatasi maksimal 5 soal. Silakan pilih jumlah soal 5 atau kurang.`);
                return false;
            }

            return true;
        }

        handleGenerateSuccess(response) {
            if (response.success) {
                this.sessionId = response.data.session_id;
                this.quizData = { questions: response.data.questions };

                // Generate quiz HTML
                const quizHtml = this.generateQuizHtml(this.quizData.questions, this.sessionId);

                // Hide form and show quiz
                $('.ai-soal-edu-form').hide();
                $('.ai-soal-edu-container').append(quizHtml);

                // Initialize quiz
                this.initializeQuiz();

            } else {
                alert(response.data.message || ai_soal_edu_ajax.strings.error);
            }
        }

        handleAjaxError($submitBtn, xhr, status, error) {
            console.error('AJAX Error:', error);
            alert(ai_soal_edu_ajax.strings.error || 'Terjadi kesalahan. Silakan coba lagi.');
            $submitBtn.prop('disabled', false).text(ai_soal_edu_ajax.strings.submit || 'Buat Soal');
        }

        handlePremiumGenerateSuccess(response) {
            if (response.success) {
                this.sessionId = response.data.session_id;
                this.quizData = { questions: response.data.questions };

                // Generate enhanced quiz HTML with AI review
                const quizHtml = this.generateEnhancedQuizHtml(this.quizData.questions, this.sessionId, response.data.ai_review);

                // Hide form and show quiz
                $('.ai-soal-edu-form').hide();
                $('.ai-soal-edu-container').append(quizHtml);

                // Initialize enhanced quiz
                this.initializeEnhancedQuiz();

            } else {
                alert(response.data.message || ai_soal_edu_ajax.strings.error);
            }
        }

        handlePremiumAjaxError($button, xhr, status, error) {
            console.error('Premium AJAX Error:', error);
            alert(ai_soal_edu_ajax.strings.error || 'Terjadi kesalahan pada fitur premium. Silakan coba lagi.');
            $button.prop('disabled', false).removeClass('loading').html('<span class="btn-icon">🤖</span>Generate + AI Review & Pembelajaran<span class="premium-badge">PREMIUM</span>');
        }

        generateQuizHtml(questions, sessionId) {
            const totalQuestions = questions.length;
            let html = `
                <div class="quiz-container" data-session-id="${sessionId}">
                    <div class="quiz-header">
                        <h3>Kuis - ${totalQuestions} Soal</h3>
                        <div class="timer">Waktu: --:--</div>
                    </div>
                    <div class="question-container">`;

            questions.forEach((question, index) => {
                const questionNumber = index + 1;
                const isFirst = index === 0;
                const optionKeys = Object.keys(question.options).sort();

                html += `
                    <div class="question ${isFirst ? 'active' : ''}" id="question-${questionNumber}" style="display: ${isFirst ? 'block' : 'none'};">
                        <div class="question-number">Soal ${questionNumber} dari ${totalQuestions}</div>
                        <div class="question-text">${question.question}</div>
                        <ul class="options">`;

                optionKeys.forEach(optionKey => {
                    const optionText = question.options[optionKey];
                    html += `
                        <li class="option">
                            <label>
                                <input type="radio" name="question_${questionNumber}" value="${optionKey}" data-question-id="${questionNumber}">
                                <span class="option-text"><strong>${optionKey}.</strong> ${optionText}</span>
                            </label>
                        </li>`;
                });

                html += `
                        </ul>`;

                if (question.explanation) {
                    html += `
                        <div class="explanation" style="display: none; margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #28a745;">
                            <strong>Pembahasan:</strong><br>${question.explanation}
                        </div>`;
                }

                html += `
                    </div>`;
            });

            html += `
                    </div>
                    <div class="quiz-navigation">
                        <button type="button" class="btn-nav btn-prev" disabled>Sebelumnya</button>
                        <div class="quiz-progress">
                            <span id="current-question">1</span> / ${totalQuestions}
                        </div>
                        <button type="button" class="btn-nav btn-next">Selanjutnya</button>
                        <button type="button" class="btn-nav btn-submit-quiz" style="display: none;">Selesai</button>
                    </div>
                </div>

                <div class="quiz-instructions" style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 6px;">
                    <h4 style="margin-top: 0; color: #856404;">Petunjuk:</h4>
                    <ul style="margin: 0; padding-left: 20px; color: #856404;">
                        <li>Pilih satu jawaban yang paling benar untuk setiap soal.</li>
                        <li>Gunakan tombol Navigasi untuk berpindah antar soal.</li>
                        <li>Waktu akan berjalan terus, pastikan untuk menyelesaikan dalam batas waktu.</li>
                        <li>Klik "Selesai" untuk mengakhiri kuis dan melihat hasil.</li>
                        <li>Skor akan dihitung otomatis setelah kuis selesai.</li>
                    </ul>
                </div>`;

            return html;
        }

        generateEnhancedQuizHtml(questions, sessionId, aiReview) {
            const totalQuestions = questions.length;
            let html = `
                <div class="quiz-container enhanced-quiz" data-session-id="${sessionId}" data-ai-review="${encodeURIComponent(aiReview)}">
                    <div class="quiz-header">
                        <h3>🧠 Kuis Premium dengan AI Review</h3>
                        <div class="timer">Waktu: --:--</div>
                    </div>

                    <div class="question-container">`;

            questions.forEach((question, index) => {
                const questionNumber = index + 1;
                const isFirst = index === 0;
                const optionKeys = Object.keys(question.options).sort();

                html += `
                    <div class="question enhanced-question ${isFirst ? 'active' : ''}" id="question-${questionNumber}" style="display: ${isFirst ? 'block' : 'none'};">
                        <div class="question-number">Soal ${questionNumber} dari ${totalQuestions}</div>
                        <div class="question-text">${question.question}</div>
                        <ul class="options">`;

                optionKeys.forEach(optionKey => {
                    const optionText = question.options[optionKey];
                    html += `
                        <li class="option">
                            <label>
                                <input type="radio" name="question_${questionNumber}" value="${optionKey}" data-question-id="${questionNumber}">
                                <span class="option-text"><strong>${optionKey}.</strong> ${optionText}</span>
                            </label>
                        </li>`;
                });

                html += `
                        </ul>`;

                if (question.explanation) {
                    html += `
                        <div class="explanation" style="display: none; margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #28a745;">
                            <strong>Pembahasan:</strong><br>${question.explanation}
                        </div>`;
                }

                html += `
                    </div>`;
            });

            html += `
                    </div>
                    <div class="quiz-navigation">
                        <button type="button" class="btn-nav btn-prev" disabled>Sebelumnya</button>
                        <div class="quiz-progress">
                            <span id="current-question">1</span> / ${totalQuestions}
                        </div>
                        <button type="button" class="btn-nav btn-next">Selanjutnya</button>
                        <button type="button" class="btn-nav btn-submit-quiz" style="display: none;">Selesai</button>
                    </div>
                </div>

                <div class="quiz-instructions enhanced-instructions" style="margin-top: 20px; padding: 15px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border-radius: 6px;">
                    <h4 style="margin-top: 0; color: white;">🎓 Fitur Premium:</h4>
                    <ul style="margin: 0; padding-left: 20px; color: white;">
                        <li><strong>AI Review di Akhir:</strong> Analisis mendalam berdasarkan performa Anda setelah selesai</li>
                        <li><strong>Pembelajaran Terpersonalisasi:</strong> Feedback yang disesuaikan dengan skor dan kesalahan Anda</li>
                        <li><strong>Pembahasan Detail:</strong> Penjelasan lengkap untuk setiap jawaban</li>
                        <li><strong>Timer Lebih Lama:</strong> 45 menit untuk belajar dan berpikir optimal</li>
                        <li><strong>Insights Pintar:</strong> Rekomendasi pembelajaran berdasarkan performa Anda</li>
                    </ul>
                </div>`;

            return html;
        }

        initializeQuiz() {
            this.currentQuestionIndex = 0;
            this.userAnswers = {};

            // Calculate dynamic timer based on questions and difficulty
            this.timeLeft = this.calculateQuizTime(false);

            this.showQuestion(0);
            this.startTimer();

            // Update navigation buttons
            this.updateNavigationButtons();
        }

        initializeEnhancedQuiz() {
            this.currentQuestionIndex = 0;
            this.userAnswers = {};

            // Calculate dynamic timer for premium (with extra time for learning)
            this.timeLeft = this.calculateQuizTime(true);

            this.showQuestion(0);
            this.startEnhancedTimer();

            // Update navigation buttons
            this.updateNavigationButtons();
        }

        calculateQuizTime(isPremium = false) {
            const questions = this.quizData.questions;
            const totalQuestions = questions.length;

            // Get difficulty level from form data
            const jenjang = this.getJenjangFromForm();
            const kelas = this.getKelasFromForm();

            // Base time per question based on difficulty
            let baseTimePerQuestion = 3; // Default 3 minutes for SD

            if (jenjang === 'SMP') {
                baseTimePerQuestion = 4; // 4 minutes for SMP
            } else if (jenjang === 'SMA') {
                baseTimePerQuestion = 5; // 5 minutes for SMA
            }

            // Calculate total base time
            let totalTime = totalQuestions * baseTimePerQuestion * 60; // Convert to seconds

            // Apply minimum and maximum limits
            const minTime = 15 * 60; // 15 minutes minimum
            const maxTime = 60 * 60; // 60 minutes maximum

            totalTime = Math.max(minTime, Math.min(maxTime, totalTime));

            // Add extra time for premium (25% more for learning)
            if (isPremium) {
                totalTime = Math.floor(totalTime * 1.25);
                totalTime = Math.min(maxTime, totalTime); // Don't exceed max even for premium
            }

            return totalTime;
        }

        getJenjangFromForm() {
            const jenjangSelect = document.getElementById('jenjang');
            return jenjangSelect ? jenjangSelect.value || 'SD' : 'SD';
        }

        getKelasFromForm() {
            const kelasSelect = document.getElementById('kelas');
            return kelasSelect ? parseInt(kelasSelect.value) || 1 : 1;
        }

        startEnhancedTimer() {
            this.updateTimerDisplay();

            this.timer = setInterval(() => {
                this.timeLeft--;

                if (this.timeLeft <= 0) {
                    this.handleTimeUp();
                    return;
                }

                this.updateTimerDisplay();

                // Enhanced warnings
                if (this.timeLeft === 600) { // 10 minutes left
                    $('.timer').addClass('warning');
                    alert('⏰ 10 menit lagi! Manfaatkan waktu untuk memahami pembahasan AI.');
                } else if (this.timeLeft === 300) { // 5 minutes left
                    $('.timer').addClass('critical');
                    alert('⚠️ 5 menit lagi! Pastikan semua jawaban sudah diisi.');
                }
            }, 1000);
        }

        showQuestion(index) {
            const $questions = $('.question');
            $questions.hide();
            $questions.eq(index).show();

            this.currentQuestionIndex = index;

            // Scroll to question
            $('html, body').animate({
                scrollTop: $('.question-container').offset().top - 20
            }, 300);
        }

        goToPreviousQuestion() {
            if (this.currentQuestionIndex > 0) {
                this.showQuestion(this.currentQuestionIndex - 1);
                this.updateNavigationButtons();
            }
        }

        goToNextQuestion() {
            const totalQuestions = $('.question').length;

            if (this.currentQuestionIndex < totalQuestions - 1) {
                this.showQuestion(this.currentQuestionIndex + 1);
                this.updateNavigationButtons();
            }
        }

        updateNavigationButtons() {
            const $prevBtn = $('.btn-prev');
            const $nextBtn = $('.btn-next');
            const $submitBtn = $('.btn-submit-quiz');
            const totalQuestions = $('.question').length;

            $prevBtn.prop('disabled', this.currentQuestionIndex === 0);
            $nextBtn.prop('disabled', this.currentQuestionIndex === totalQuestions - 1);
            $submitBtn.toggle(this.currentQuestionIndex === totalQuestions - 1);
        }

        startTimer() {
            this.updateTimerDisplay();

            this.timer = setInterval(() => {
                this.timeLeft--;

                if (this.timeLeft <= 0) {
                    this.handleTimeUp();
                    return;
                }

                this.updateTimerDisplay();

                // Warning when 5 minutes left
                if (this.timeLeft === 300) {
                    $('.timer').addClass('warning');
                }
            }, 1000);
        }

        updateTimerDisplay() {
            const minutes = Math.floor(this.timeLeft / 60);
            const seconds = this.timeLeft % 60;
            const timeString = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

            $('.timer').text(`Waktu: ${timeString}`);
        }

        handleTimeUp() {
            clearInterval(this.timer);
            alert(ai_soal_edu_ajax.strings.time_up || 'Waktu habis!');
            this.submitQuiz();
        }

        handleQuizSubmit() {
            if (confirm(ai_soal_edu_ajax.strings.confirm_submit || 'Apakah Anda yakin ingin mengakhiri kuis?')) {
                this.submitQuiz();
            }
        }

        submitQuiz() {
            if (this.isSubmitting) return;

            this.isSubmitting = true;
            clearInterval(this.timer);

            // Show loading for premium quizzes (AI review generation)
            const $quizContainer = $('.enhanced-quiz');
            const isPremium = $quizContainer.length > 0;

            if (isPremium) {
                // Show loading overlay for AI review generation
                this.showQuizLoading('🤖 Menganalisis performa Anda & menghasilkan AI Review...');
            }

            // Collect all answers
            $('.question').each((index, question) => {
                const $question = $(question);
                const questionId = index + 1;
                const selectedAnswer = $question.find('input[type="radio"]:checked').val();

                if (selectedAnswer) {
                    this.userAnswers[questionId] = selectedAnswer;
                }
            });

            // Send answers to server for scoring
            this.saveQuizResult(this.userAnswers);
        }

        showQuizLoading(message) {
            const loadingHtml = `
                <div class="quiz-loading-overlay" id="quiz-loading-overlay">
                    <div class="loading-content">
                        <div class="loading-spinner"></div>
                        <p>${message}</p>
                    </div>
                </div>
            `;

            $('.quiz-container').append(loadingHtml);
        }

        hideQuizLoading() {
            $('#quiz-loading-overlay').remove();
        }

        saveQuizResult(userAnswers) {
            const formData = {
                action: 'save_quiz_result',
                nonce: ai_soal_edu_ajax.nonce,
                session_id: this.sessionId,
                jawaban_siswa: userAnswers
            };

            $.ajax({
                url: ai_soal_edu_ajax.ajax_url,
                type: 'POST',
                data: formData,
                success: this.handleResultSuccess.bind(this),
                error: this.handleResultError.bind(this)
            });
        }

        handleResultSuccess(response) {
            if (response.success) {
                // For premium quizzes, generate performance-based AI review
                const $quizContainer = $('.enhanced-quiz');
                if ($quizContainer.length > 0) {
                    this.generatePerformanceAIReview(response.data, $quizContainer.data('session-id'));
                } else {
                    this.hideQuizLoading();
                    this.showResultsModal(response.data);
                }
            } else {
                this.hideQuizLoading();
                alert(response.data.message || ai_soal_edu_ajax.strings.error);
                this.isSubmitting = false;
            }
        }

        generatePerformanceAIReview(quizData, sessionId) {
            const formData = {
                action: 'generate_performance_ai_review',
                nonce: ai_soal_edu_ajax.nonce,
                session_id: sessionId,
                skor: quizData.skor,
                jawaban_siswa: this.userAnswers
            };

            $.ajax({
                url: ai_soal_edu_ajax.ajax_url,
                type: 'POST',
                data: formData,
                success: (response) => {
                    if (response.success) {
                        // Update quiz data with new AI review
                        quizData.ai_review = response.data.ai_review;
                        const $quizContainer = $('.enhanced-quiz');
                        $quizContainer.data('ai-review', response.data.ai_review);
                    }
                    // Show results modal regardless of AI review success
                    this.showResultsModal(quizData);
                },
                error: (xhr, status, error) => {
                    console.error('AI Review generation failed:', error);
                    // Still show results modal even if AI review fails
                    this.showResultsModal(quizData);
                }
            });
        }

        handleResultError(xhr, status, error) {
            console.error('Result save error:', error);
            alert(ai_soal_edu_ajax.strings.error || 'Gagal menyimpan hasil. Silakan coba lagi.');
            this.isSubmitting = false;
        }

        showResultsModal(data) {
            // Check if this is premium quiz with AI review
            const $quizContainer = $('.enhanced-quiz');
            const isPremium = $quizContainer.length > 0;
            const aiReview = isPremium ? decodeURIComponent($quizContainer.data('ai-review') || '') : '';

            // Generate personalized learning analysis
            const learningAnalysis = this.generatePersonalizedLearningAnalysis(data.skor, isPremium ? aiReview : '');

            const modalHtml = `
                <div class="modal show" id="results-modal">
                    <div class="modal-content ${isPremium ? 'premium-modal' : ''}">
                        <div class="modal-header">
                            <h2>${isPremium ? '🎉 Hasil Kuis Premium' : 'Hasil Kuis'}</h2>
                            <div class="score-display">${data.skor}/100</div>
                        </div>
                        <div class="modal-body">
                            <div class="result-summary">
                                <div class="result-item">
                                    <span class="result-label">Skor Anda:</span>
                                    <span class="result-value">${data.skor}/100</span>
                                </div>
                                <div class="result-item">
                                    <span class="result-label">Status:</span>
                                    <span class="result-value">${this.getPerformanceStatus(data.skor)}</span>
                                </div>
                                <div class="result-item">
                                    <span class="result-label">Tipe Kuis:</span>
                                    <span class="result-value">${isPremium ? '⭐ Premium (dengan AI Review)' : '📝 Basic'}</span>
                                </div>
                            </div>

                            ${learningAnalysis}

                            ${isPremium ? this.renderDetailedAnalysis(data.skor, aiReview) : ''}

                            <div class="modal-actions">
                                <button class="btn-close-modal">Tutup & Kembali</button>
                                ${isPremium ? '<button class="btn-generate-new">Buat Kuis Baru</button>' : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;

            $('body').append(modalHtml);

            // Bind generate new quiz button
            if (isPremium) {
                $('.btn-generate-new').on('click', () => {
                    location.reload();
                });
            }
        }

        getPerformanceStatus(score) {
            if (score >= 90) return '🏆 Sempurna - Luar Biasa!';
            if (score >= 80) return '🎉 Sangat Baik - Hebat!';
            if (score >= 70) return '✅ Baik - Lulus!';
            if (score >= 60) return '⚠️ Cukup - Perlu Latihan Lebih';
            if (score >= 50) return '📚 Perlu Belajar Lagi';
            return '🎓 Mari Belajar Bersama';
        }

        generatePersonalizedLearningAnalysis(score, aiReview) {
            let analysis = '';

            if (score >= 80) {
                analysis = `
                    <div class="learning-feedback excellent">
                        <h4>🌟 Analisis Pembelajaran</h4>
                        <p><strong>Selamat!</strong> Anda telah menunjukkan pemahaman yang sangat baik terhadap materi ini.
                        Pertahankan performa excellent ini dengan terus berlatih soal-soal yang lebih challenging.</p>
                        <div class="tips">
                            <strong>💡 Tips untuk Level Berikutnya:</strong>
                            <ul>
                                <li>Coba soal dengan tingkat kesulitan lebih tinggi</li>
                                <li>Praktikkan variasi soal yang berbeda</li>
                                <li>Ajari teman atau keluarga tentang materi ini</li>
                            </ul>
                        </div>
                    </div>
                `;
            } else if (score >= 60) {
                analysis = `
                    <div class="learning-feedback good">
                        <h4>📈 Analisis Pembelajaran</h4>
                        <p>Anda memiliki dasar yang baik, namun masih ada ruang untuk improvement.
                        Fokus pada konsep-konsep yang belum fully dipahami.</p>
                        <div class="tips">
                            <strong>🎯 Area Fokus:</strong>
                            <ul>
                                <li>Perhatikan pembahasan soal yang salah</li>
                                <li>Review konsep dasar yang masih lemah</li>
                                <li>Latihan soal tambahan untuk reinforcement</li>
                            </ul>
                        </div>
                    </div>
                `;
            } else {
                analysis = `
                    <div class="learning-feedback needs-improvement">
                        <h4>🎓 Analisis Pembelajaran</h4>
                        <p>Mari kita identifikasi area yang perlu diperbaiki bersama. Setiap kesalahan adalah kesempatan untuk belajar!</p>
                        <div class="tips">
                            <strong>🚀 Strategi Improvement:</strong>
                            <ul>
                                <li>Review ulang konsep-konsep dasar</li>
                                <li>Perhatikan pola kesalahan yang sering terjadi</li>
                                <li>Praktikkan dengan soal yang lebih sederhana dulu</li>
                                <li>Tanyakan pada guru atau teman yang paham</li>
                            </ul>
                        </div>
                    </div>
                `;
            }

            return analysis;
        }

        renderDetailedAnalysis(score, aiReview) {
            if (!aiReview) return '';

            return `
                <div class="ai-detailed-analysis">
                    <h4>🤖 AI Review & Pembelajaran Mendalam</h4>
                    <div class="ai-review-content">
                        ${aiReview}
                    </div>

                    <div class="personalized-insights">
                        <h5>🔍 Insights Berdasarkan Performa Anda (${score}/100)</h5>
                        <div class="insights-content">
                            ${this.generatePerformanceInsights(score)}
                        </div>
                    </div>
                </div>
            `;
        }

        generatePerformanceInsights(score) {
            let insights = '';

            if (score >= 80) {
                insights = `
                    <p><strong>🎯 Kekuatan Anda:</strong> Pemahaman konsep yang solid dan kemampuan application yang baik.</p>
                    <p><strong>🎪 Tantangan Selanjutnya:</strong> Tingkatkan kecepatan dan akurasi untuk kompetisi level lebih tinggi.</p>
                    <p><strong>📚 Rekomendasi:</strong> Fokus pada problem solving advanced dan reasoning skills.</p>
                `;
            } else if (score >= 60) {
                insights = `
                    <p><strong>💪 Area Kuat:</strong> Kemampuan basic understanding cukup baik.</p>
                    <p><strong>🎯 Perlu Ditingkatkan:</strong> Practice lebih banyak pada application dan problem solving.</p>
                    <p><strong>📚 Rekomendasi:</strong> Review konsep-konsep yang masih ambigu dan latihan soal bervariasi.</p>
                `;
            } else {
                insights = `
                    <p><strong>🌱 Mulai dari Dasar:</strong> Fokus pada pemahaman konsep fundamental terlebih dahulu.</p>
                    <p><strong>🎯 Prioritas Belajar:</strong> Master basic concepts sebelum lanjut ke application.</p>
                    <p><strong>📚 Rekomendasi:</strong> Gunakan sumber belajar tambahan dan latihan bertahap dari mudah ke sulit.</p>
                `;
            }

            return insights;
        }

        closeModal() {
            $('#results-modal').remove();
            // Optionally reload page or redirect
            location.reload();
        }

        handleModalClick(e) {
            if (e.target.id === 'results-modal') {
                this.closeModal();
            }
        }

        handleJenjangChange(e) {
            const jenjang = $(e.target).val();
            const $kelasSelect = $('#kelas');
            const $mapelSelect = $('#mata_pelajaran');
            const $tipeSoalSelect = $('#tipe_soal');

            // Clear kelas options
            $kelasSelect.empty().append('<option value="">Pilih Kelas</option>');

            // Clear mata pelajaran options
            $mapelSelect.empty().append('<option value="">Pilih Mata Pelajaran</option>');

            // Clear tipe soal options
            $tipeSoalSelect.empty().append('<option value="">Pilih Tipe Soal</option>');

            if (jenjang) {
                // Update kelas options based on jenjang
                const kelasOptions = this.getKelasOptions(jenjang);
                Object.keys(kelasOptions).forEach(value => {
                    $kelasSelect.append(`<option value="${value}">${kelasOptions[value]}</option>`);
                });

                // Update tipe soal options based on jenjang (default kelas 0)
                const tipeSoalOptions = this.getTipeSoalOptions(jenjang, 0);
                Object.keys(tipeSoalOptions).forEach(key => {
                    $tipeSoalSelect.append(`<option value="${key}">${tipeSoalOptions[key]}</option>`);
                });
            }
        }

        handleKelasChange(e) {
            const jenjang = $('#jenjang').val();
            const kelas = $(e.target).val();
            const $mapelSelect = $('#mata_pelajaran');
            const $tipeSoalSelect = $('#tipe_soal');

            // Clear mata pelajaran options
            $mapelSelect.empty().append('<option value="">Pilih Mata Pelajaran</option>');

            // Clear tipe soal options
            $tipeSoalSelect.empty().append('<option value="">Pilih Tipe Soal</option>');

            if (jenjang && kelas) {
                // Update mata pelajaran options based on jenjang and kelas
                const options = this.getMapelOptions(jenjang, parseInt(kelas));
                Object.keys(options).forEach(key => {
                    $mapelSelect.append(`<option value="${key}">${options[key]}</option>`);
                });

                // Update tipe soal options based on jenjang and kelas
                const tipeSoalOptions = this.getTipeSoalOptions(jenjang, parseInt(kelas));
                Object.keys(tipeSoalOptions).forEach(key => {
                    $tipeSoalSelect.append(`<option value="${key}">${tipeSoalOptions[key]}</option>`);
                });
            }
        }

        getKelasOptions(jenjang) {
            const options = {
                'SD': {
                    1: 'Kelas 1',
                    2: 'Kelas 2',
                    3: 'Kelas 3',
                    4: 'Kelas 4',
                    5: 'Kelas 5',
                    6: 'Kelas 6'
                },
                'SMP': {
                    7: 'Kelas 7',
                    8: 'Kelas 8',
                    9: 'Kelas 9'
                },
                'SMA': {
                    10: 'Kelas 10',
                    11: 'Kelas 11',
                    12: 'Kelas 12'
                }
            };

            return options[jenjang] || {};
        }

        getTipeSoalOptions(jenjang = '', kelas = 0) {
            kelas = parseInt(kelas);
            const options = {};

            // Always include "all types" option
            options['semua-tipe-soal'] = '🎲 Semua Tipe Soal (Campuran)';

            // Base options for all levels
            options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';

            switch (jenjang) {
                case 'SD':
                    options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';
                    options['benar-salah'] = '✅ Benar/Salah (True/False)';

                    if (kelas >= 4) {
                        options['menjodohkan'] = '🔗 Menjodohkan (Matching)';
                    }
                    break;

                case 'SMP':
                    options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';
                    options['benar-salah'] = '✅ Benar/Salah (True/False)';
                    options['menjodohkan'] = '🔗 Menjodohkan (Matching)';
                    options['pilihan-ganda-kompleks'] = '🎯 Pilihan Ganda Kompleks (Multiple Correct)';
                    break;

                case 'SMA':
                    options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';
                    options['benar-salah'] = '✅ Benar/Salah (True/False)';
                    options['menjodohkan'] = '🔗 Menjodohkan (Matching)';
                    options['pilihan-ganda-kompleks'] = '🎯 Pilihan Ganda Kompleks (Multiple Correct)';
                    break;

                default:
                    // Default fallback
                    options['pilihan-ganda'] = '📝 Pilihan Ganda (A/B/C/D)';
                    options['benar-salah'] = '✅ Benar/Salah (True/False)';
                    break;
            }

            return options;
        }

        getMapelOptions(jenjang, kelas = 0) {
            const options = {};
            kelas = parseInt(kelas);

            // Always include "all subjects" option
            options['semua-mata-pelajaran'] = '🎲 Semua Mata Pelajaran (Campuran)';

            switch (jenjang) {
                case 'SD':
                    if (kelas >= 1 && kelas <= 2) {
                        // Kelas 1-2 SD
                        options['bahasa-indonesia'] = 'Bahasa Indonesia';
                        options['matematika'] = 'Matematika';
                        options['pjok'] = 'Pendidikan Jasmani, Olahraga, dan Kesehatan';
                        options['pendidikan-pancasila'] = 'Pendidikan Pancasila';
                        options['seni-tari'] = 'Seni Tari';
                    } else if (kelas >= 3 && kelas <= 4) {
                        // Kelas 3-4 SD
                        options['bahasa-indonesia'] = 'Bahasa Indonesia';
                        options['bahasa-inggris'] = 'Bahasa Inggris';
                        options['ipas'] = 'Ilmu Pengetahuan Alam dan Sosial';
                        options['matematika'] = 'Matematika';
                        options['pjok'] = 'Pendidikan Jasmani, Olahraga, dan Kesehatan';
                        options['pendidikan-pancasila'] = 'Pendidikan Pancasila';
                        options['seni-rupa'] = 'Seni Rupa';
                    } else if (kelas >= 5 && kelas <= 6) {
                        // Kelas 5-6 SD
                        options['bahasa-indonesia'] = 'Bahasa Indonesia';
                        options['bahasa-inggris'] = 'Bahasa Inggris';
                        options['ipas'] = 'Ilmu Pengetahuan Alam dan Sosial';
                        options['matematika'] = 'Matematika';
                        options['pjok'] = 'Pendidikan Jasmani, Olahraga, dan Kesehatan';
                        options['pendidikan-pancasila'] = 'Pendidikan Pancasila';
                    } else {
                        // Default untuk SD
                        options['bahasa-indonesia'] = 'Bahasa Indonesia';
                        options['matematika'] = 'Matematika';
                    }
                    break;

                case 'SMP':
                    // Mata pelajaran SMP sesuai kurikulum
                    options['bahasa-indonesia'] = 'Bahasa Indonesia';
                    options['bahasa-inggris'] = 'Bahasa Inggris';
                    options['ipa'] = 'Ilmu Pengetahuan Alam';
                    options['ips'] = 'Ilmu Pengetahuan Sosial';
                    options['informatika'] = 'Informatika';
                    options['kimia'] = 'Kimia';
                    options['matematika'] = 'Matematika';
                    options['pendidikan-pancasila'] = 'Pendidikan Pancasila';
                    options['seni-rupa'] = 'Seni Rupa';
                    break;

                case 'SMA':
                    if (kelas == 10) {
                        // Kelas 10 SMA
                        options['bahasa-indonesia'] = 'Bahasa Indonesia';
                        options['bahasa-inggris'] = 'Bahasa Inggris';
                        options['biologi'] = 'Biologi';
                        options['ekonomi'] = 'Ekonomi';
                        options['ipa'] = 'Ilmu Pengetahuan Alam (IPA)';
                        options['ips'] = 'Ilmu Pengetahuan Sosial (IPS)';
                        options['informatika'] = 'Informatika';
                        options['matematika'] = 'Matematika';
                        options['pjok'] = 'Pendidikan Jasmani, Olahraga, dan Kesehatan';
                        options['pendidikan-pancasila'] = 'Pendidikan Pancasila';
                        options['seni-musik'] = 'Seni Musik';
                        options['seni-rupa'] = 'Seni Rupa';
                        options['seni-tari'] = 'Seni Tari';
                        options['prakarya'] = 'Prakarya';
                    } else if (kelas >= 11 && kelas <= 12) {
                        // Kelas 11-12 SMA
                        options['antropologi'] = 'Antropologi';
                        options['bahasa-asing'] = 'Bahasa Asing';
                        options['bahasa-indonesia'] = 'Bahasa Indonesia';
                        options['bahasa-inggris'] = 'Bahasa Inggris';
                        options['bahasa-inggris-tingkat-lanjut'] = 'Bahasa Inggris Tingkat Lanjut';
                        options['biologi'] = 'Biologi';
                        options['ekonomi'] = 'Ekonomi';
                        options['fisika'] = 'Fisika';
                        options['geografi'] = 'Geografi';
                        options['informatika'] = 'Informatika';
                        options['kimia'] = 'Kimia';
                        options['matematika'] = 'Matematika';
                        options['pjok'] = 'Pendidikan Jasmani, Olahraga, dan Kesehatan';
                        options['pendidikan-pancasila'] = 'Pendidikan Pancasila';
                        options['prakarya'] = 'Prakarya';
                        options['sejarah'] = 'Sejarah';
                        options['seni-musik'] = 'Seni Musik';
                        options['seni-tari'] = 'Seni Tari';
                        options['sosiologi'] = 'Sosiologi';
                    } else {
                        // Default untuk SMA
                        options['bahasa-indonesia'] = 'Bahasa Indonesia';
                        options['matematika'] = 'Matematika';
                        options['bahasa-inggris'] = 'Bahasa Inggris';
                    }
                    break;
            }

            return options;
        }

        handleKeydown(e) {
            // Allow keyboard navigation in quiz
            if (!$('.quiz-container').length) return;

            switch(e.key) {
                case 'ArrowLeft':
                    e.preventDefault();
                    this.goToPreviousQuestion();
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    this.goToNextQuestion();
                    break;
            }
        }
    }

    // Initialize when document is ready
    $(document).ready(function() {
        new AISoalEdu();
    });

})(jQuery);
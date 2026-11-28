/**
 * AI Soal Edu Frontend Application
 */

(function($) {
    'use strict';

    const STORAGE_KEY = 'ai_soal_edu_active_quiz';
    const MAX_STORAGE_AGE_MS = 6 * 60 * 60 * 1000; // 6 hours

    class AISoalEdu {
        constructor() {
            this.cfg = window.ai_soal_edu_ajax || {};
            this.curriculum = this.cfg.curriculum || {};
            this.icons = this.cfg.icons || {};
            this.strings = this.cfg.strings || {};
            this.isLoggedIn = Boolean(this.cfg.is_logged_in);
            this.maxSoalGuest = parseInt(this.cfg.max_soal_guest, 10) || 5;
            this.maxSoalMember = parseInt(this.cfg.max_soal_member, 10) || 20;

            this.resetState();
            this.init();
        }

        resetState() {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
            this.quizData = null;
            this.quizMeta = {};
            this.currentQuestionIndex = 0;
            this.userAnswers = {};
            this.flaggedQuestions = new Set();
            this.checkedPractice = {};
            this.timeLeft = 0;
            this.elapsedSeconds = 0;
            this.sessionId = null;
            this.sessionToken = '';
            this.isSubmitting = false;
            this.quizCompleted = false;
            this.lastResultData = null;
            this.lastResultOpts = {};
            this.isFocusMode = false;
            this.warned5Min = false;
            this.warned1Min = false;
        }

        init() {
            this.bindEvents();
            this.restoreFontSizePreference();
            this.syncInitialFormDropdowns();
            this.checkSavedSession();
        }

        bindEvents() {
            $(document).on('submit', '.ai-soal-edu-form', this.handleFormSubmit.bind(this));
            $(document).on('click', '#btn-premium-ai-review', this.handlePremiumAIReview.bind(this));

            $(document).on('change', '#jenjang', this.handleJenjangChange.bind(this));
            $(document).on('change', '#kelas', this.handleKelasChange.bind(this));

            $(document).on('click', '.btn-prev', this.goToPreviousQuestion.bind(this));
            $(document).on('click', '.btn-next', this.goToNextQuestion.bind(this));
            $(document).on('click', '.btn-submit-quiz, #btn-submit-sidebar', this.handleQuizSubmit.bind(this));
            $(document).on('click', '#btn-flag-question', this.toggleFlagCurrentQuestion.bind(this));
            $(document).on('click', '#btn-check-practice', this.handleCheckPracticeAnswer.bind(this));
            $(document).on('click', '#btn-toggle-focus', () => this.toggleFocusMode());
            $(document).on('click', '.btn-font-size', this.handleFontSizeChange.bind(this));
            $(document).on('click', '.nav-q-btn', (e) => {
                const idx = parseInt($(e.currentTarget).data('index'), 10);
                if (!Number.isNaN(idx)) {
                    this.showQuestion(idx);
                }
            });

            // Track user answers across all question types
            $(document).on('change', '.question input[type="radio"]', this.handleRadioChange.bind(this));
            $(document).on('change', '.question input[type="checkbox"]', this.handleCheckboxChange.bind(this));
            $(document).on('change', '.question .matching-select', this.handleMatchingChange.bind(this));

            // Resume banner actions
            $(document).on('click', '.btn-resume-quiz', this.resumeSavedSession.bind(this));
            $(document).on('click', '.btn-discard-quiz', this.discardSavedSession.bind(this));

            // Modal & History actions
            $(document).on('click', '.btn-close-modal', this.closeModal.bind(this));
            $(document).on('click', '.btn-print-results', () => window.print());
            $(document).on('click', '.btn-generate-new', () => {
                this.closeModal();
                this.returnToForm();
            });
            $(document).on('click', '#btn-request-ai-review', this.handleOnDemandAIReview.bind(this));
            $(document).on('click', '#btn-start-remedial', this.handleStartRemedialQuiz.bind(this));
            $(document).on('click', '.breakdown-filter-btn', this.handleBreakdownFilter.bind(this));
            $(document).on('click', '.modal', this.handleModalClick.bind(this));
            $(document).on('click', '.btn-view-history-detail', this.handleViewHistoryDetail.bind(this));

            // Keyboard navigation
            $(document).on('keydown', this.handleKeydown.bind(this));
        }

        /* =========================================================
           SECURITY & RENDERING HELPERS
        ========================================================= */

        escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        icon(name, extraClass = '') {
            const path = this.icons[name];
            if (!path) return '';
            const cls = `ai-soal-icon ai-soal-icon-${this.escapeHtml(name)} ${extraClass}`.trim();
            return `<svg class="${cls}" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${path}</svg>`;
        }

        sanitizeHtml(html) {
            if (!html) return '';
            try {
                const parser = new DOMParser();
                const doc = parser.parseFromString(String(html), 'text/html');
                const blockedTags = doc.querySelectorAll('script, iframe, object, embed, link, style, form, meta, base');
                blockedTags.forEach((el) => el.remove());

                const all = doc.body.querySelectorAll('*');
                all.forEach((el) => {
                    Array.from(el.attributes).forEach((attr) => {
                        const name = attr.name.toLowerCase();
                        const val = attr.value.trim().toLowerCase();
                        if (name.startsWith('on')) {
                            el.removeAttribute(attr.name);
                        } else if ((name === 'href' || name === 'src') && (val.startsWith('javascript:') || val.startsWith('data:'))) {
                            el.removeAttribute(attr.name);
                        }
                    });
                });
                return doc.body.innerHTML;
            } catch (err) {
                return this.escapeHtml(html);
            }
        }

        renderMath(container) {
            if (!this.cfg.enable_katex || typeof window.renderMathInElement !== 'function' || !container) {
                return;
            }
            try {
                window.renderMathInElement(container, {
                    delimiters: [
                        { left: '$$', right: '$$', display: true },
                        { left: '$', right: '$', display: false },
                        { left: '\\[', right: '\\]', display: true },
                        { left: '\\(', right: '\\)', display: false }
                    ],
                    throwOnError: false
                });
            } catch (e) {
                // Keep plain text gracefully
            }
        }

        /* =========================================================
           CASCADING FORM DROPDOWNS (SINGLE SOURCE FROM PHP)
        ========================================================= */

        syncInitialFormDropdowns() {
            const $jenjang = $('#jenjang');
            if (!$jenjang.length) return;

            const jVal = $jenjang.val();
            const kVal = $('#kelas').val();
            const mVal = $('#mata_pelajaran').val();
            const tVal = $('#tipe_soal').val();

            if (jVal) {
                this.populateSelect('#kelas', this.curriculum.kelas?.[jVal] || {}, 'Pilih Kelas', kVal);
                const effectiveKelas = $('#kelas').val() || '0';
                this.populateSelect('#mata_pelajaran', this.curriculum.mapel?.[jVal]?.[effectiveKelas] || {}, 'Pilih Mata Pelajaran', mVal);
                this.populateSelect('#tipe_soal', this.curriculum.tipe_soal?.[jVal]?.[effectiveKelas] || {}, 'Pilih Tipe Soal', tVal);
            }
        }

        populateSelect(selector, optionsMap, placeholderText, preserveVal = '') {
            const $el = $(selector);
            $el.empty().append(`<option value="">${this.escapeHtml(placeholderText)}</option>`);
            Object.keys(optionsMap).forEach((key) => {
                const selected = String(key) === String(preserveVal) ? ' selected' : '';
                $el.append(`<option value="${this.escapeHtml(key)}"${selected}>${this.escapeHtml(optionsMap[key])}</option>`);
            });
        }

        handleJenjangChange(e) {
            const jenjang = $(e.target).val();
            const kelasMap = (this.curriculum.kelas && this.curriculum.kelas[jenjang]) || {};
            const mapelMap = (this.curriculum.mapel && this.curriculum.mapel[jenjang] && this.curriculum.mapel[jenjang]['0']) || {};
            const tipeMap = (this.curriculum.tipe_soal && this.curriculum.tipe_soal[jenjang] && this.curriculum.tipe_soal[jenjang]['0']) || {};

            this.populateSelect('#kelas', kelasMap, 'Pilih Kelas');
            this.populateSelect('#mata_pelajaran', mapelMap, 'Pilih Mata Pelajaran');
            this.populateSelect('#tipe_soal', tipeMap, 'Pilih Tipe Soal');
        }

        handleKelasChange(e) {
            const jenjang = $('#jenjang').val();
            const kelas = $(e.target).val() || '0';
            if (!jenjang) return;

            const mapelMap = (this.curriculum.mapel?.[jenjang]?.[kelas]) || (this.curriculum.mapel?.[jenjang]?.['0']) || {};
            const tipeMap = (this.curriculum.tipe_soal?.[jenjang]?.[kelas]) || (this.curriculum.tipe_soal?.[jenjang]?.['0']) || {};
            const prevMapel = $('#mata_pelajaran').val();
            const prevTipe = $('#tipe_soal').val();

            this.populateSelect('#mata_pelajaran', mapelMap, 'Pilih Mata Pelajaran', prevMapel);
            this.populateSelect('#tipe_soal', tipeMap, 'Pilih Tipe Soal', prevTipe);
        }

        /* =========================================================
           FORM VALIDATION & GENERATE REQUESTS
        ========================================================= */

        handleFormSubmit(e) {
            e.preventDefault();
            const $form = $(e.target);
            const $btn = $form.find('.btn-generate');
            this.submitGenerateRequest($form, $btn, false);
        }

        handlePremiumAIReview(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            const $form = $('.ai-soal-edu-form');

            if (!this.isLoggedIn) {
                alert('Fitur AI Review & Pembelajaran hanya tersedia untuk pengguna yang sudah login.');
                return;
            }
            this.submitGenerateRequest($form, $btn, true);
        }

        submitGenerateRequest($form, $btn, isPremium) {
            if ($btn.prop('disabled') || $btn.hasClass('disabled')) {
                return;
            }

            if (!this.validateForm($form, isPremium)) {
                return;
            }

            const originalHtml = $btn.html();
            const loadingText = isPremium ? 'Membuat Soal & Analisis AI...' : (this.strings.generating || 'Sedang membuat soal...');
            $btn.prop('disabled', true).addClass('loading').html(`<span class="loading"></span><span>${this.escapeHtml(loadingText)}</span>`);

            const formData = {
                action: isPremium ? 'generate_soal_ai_review' : 'generate_soal',
                nonce: this.cfg.nonce,
                jenjang: $form.find('#jenjang').val(),
                kelas: $form.find('#kelas').val(),
                mata_pelajaran: $form.find('#mata_pelajaran').val(),
                tipe_soal: $form.find('#tipe_soal').val(),
                tingkat_kesulitan: $form.find('#tingkat_kesulitan').val() || 'sedang',
                mode: $form.find('#mode_kuis').val() || 'ujian',
                topik: $form.find('#topik').val(),
                jumlah_soal: $form.find('#jumlah_soal').val(),
                shuffle_questions: $form.find('#shuffle_questions').is(':checked') ? 1 : 0
            };

            $.ajax({
                url: this.cfg.ajax_url,
                type: 'POST',
                data: formData,
                success: (response) => {
                    if (response && response.success) {
                        this.startQuizSession(response.data, isPremium);
                    } else {
                        alert((response && response.data && response.data.message) || this.strings.error || 'Terjadi kesalahan.');
                    }
                },
                error: () => {
                    alert(this.strings.error || 'Gagal menghubungi server. Silakan coba lagi.');
                },
                complete: () => {
                    $btn.prop('disabled', false).removeClass('loading').html(originalHtml);
                }
            });
        }

        validateForm($form, isPremium = false) {
            const jenjang = $form.find('#jenjang').val();
            const kelas = $form.find('#kelas').val();
            const mataPelajaran = $form.find('#mata_pelajaran').val();
            const tipeSoal = $form.find('#tipe_soal').val();
            const jumlahSoal = parseInt($form.find('#jumlah_soal').val(), 10);

            if (!jenjang || !kelas || !mataPelajaran || !tipeSoal) {
                alert(this.strings.incomplete || 'Mohon lengkapi Jenjang, Kelas, Mata Pelajaran, dan Tipe Soal.');
                return false;
            }

            if (!isPremium && !this.isLoggedIn && jumlahSoal > this.maxSoalGuest) {
                alert(this.strings.guest_limit || `Pengguna guest maksimal ${this.maxSoalGuest} soal.`);
                return false;
            }

            const maxPremium = Math.min(5, this.maxSoalMember);
            if (isPremium && jumlahSoal > maxPremium) {
                alert(`Fitur AI Review dibatasi maksimal ${maxPremium} soal per sesi.`);
                return false;
            }

            return true;
        }

        /* =========================================================
           QUIZ INITIALIZATION & RENDERING (ALL 4 QUESTION TYPES)
        ========================================================= */

        startQuizSession(data, isPremium, restoredState = null) {
            this.resetState();

            this.sessionId = data.session_id;
            this.sessionToken = data.session_token || '';
            this.quizData = { questions: data.questions || [] };
            this.quizMeta = {
                mode: data.mode || 'ujian',
                jenjang: data.jenjang || 'SD',
                kelas: data.kelas || 1,
                mapelLabel: data.mata_pelajaran_label || '',
                topik: data.topik || '',
                difficulty: data.tingkat_kesulitan || 'sedang',
                isPremium: Boolean(isPremium),
                isRemedial: Boolean(data.is_remedial),
                initialAiReview: data.ai_review || ''
            };

            if (restoredState) {
                this.userAnswers = restoredState.userAnswers || {};
                this.flaggedQuestions = new Set(restoredState.flaggedQuestions || []);
                this.checkedPractice = restoredState.checkedPractice || {};
                this.elapsedSeconds = parseInt(restoredState.elapsedSeconds, 10) || 0;
                this.timeLeft = parseInt(restoredState.timeLeft, 10) || this.calculateQuizTime(isPremium);
            } else {
                this.timeLeft = this.calculateQuizTime(isPremium);
            }

            this.hydrateQuizWorkspace();
            this.showQuestion(0);
            this.startClock();
            this.persistSession();
        }

        hydrateQuizWorkspace() {
            const $workspace = $('#ai-soal-quiz-workspace');
            const $container = $workspace.find('.quiz-container');
            const questions = this.quizData.questions;
            const total = questions.length;
            const isPremium = this.quizMeta.isPremium;
            const isPractice = this.quizMeta.mode === 'latihan';

            $container
                .toggleClass('enhanced-quiz', isPremium)
                .attr('data-session-id', this.sessionId);

            $('#quiz-title').html(
                this.quizMeta.isRemedial
                    ? `${this.icon('repeat')} Latihan Ulang Soal Salah — ${total} Soal`
                    : (isPremium
                        ? `${this.icon('brain')} Kuis AI Review — ${total} Soal`
                        : `${isPractice ? this.icon('book-open') : this.icon('clock')} ${isPractice ? 'Mode Latihan' : 'Mode Ujian'} — ${total} Soal`)
            );

            const badges = [
                `${this.quizMeta.jenjang} Kelas ${this.quizMeta.kelas}`,
                this.quizMeta.mapelLabel,
                this.quizMeta.isRemedial ? 'Remedial' : (isPractice ? 'Latihan' : 'Ujian')
            ].filter(Boolean);

            $('#quiz-meta-badges').html(
                badges.map((b) => `<span class="quiz-badge">${this.escapeHtml(b)}</span>`).join('')
            );

            $('#quiz-banner-alert').hide().removeClass('is-warning is-critical').empty();
            $('#total-questions').text(total);
            $('#btn-check-practice').toggle(isPractice);

            // Render questions
            const $qContainer = $('#quiz-question-container').empty();
            questions.forEach((q, index) => {
                $qContainer.append(this.buildSingleQuestionHtml(q, index, total, isPremium));
            });

            // Restore pre-filled answers if resumed
            this.applySavedAnswersToDom();

            // Render navigator grid
            const $navGrid = $('#question-navigator-grid').empty();
            questions.forEach((q, index) => {
                $navGrid.append(
                    `<button type="button" class="nav-q-btn" data-index="${index}" data-question-id="${q.id}">${index + 1}</button>`
                );
            });

            // Hide form / history & resume banner, show quiz
            $('#ai-soal-resume-banner').hide();
            if ($('.ai-soal-edu-form').length) {
                $('.ai-soal-edu-form').hide();
            } else {
                $('.history-card').hide();
            }
            $workspace.show();

            this.renderMath($qContainer[0]);
            this.updateNavigatorStates();
            this.updateProgressBar();
        }

        buildSingleQuestionHtml(question, index, totalQuestions, isPremium) {
            const qNum = index + 1;
            const qId = question.id || qNum;
            const qType = question.type || 'pilihan-ganda';

            const typeBadges = {
                'pilihan-ganda': 'Pilihan Ganda',
                'benar-salah': 'Benar / Salah',
                'menjodohkan': 'Menjodohkan',
                'pilihan-ganda-kompleks': 'Pilihan Ganda Kompleks'
            };

            let bodyHtml = '';

            if (question.passage) {
                bodyHtml += `
                    <div class="question-passage">
                        <div class="passage-label">${this.icon('file-text', 'ai-soal-icon-sm')} Wacana / Bacaan</div>
                        <div class="passage-body">${this.sanitizeHtml(question.passage)}</div>
                    </div>`;
            }

            bodyHtml += `<div class="question-text">${this.sanitizeHtml(question.question)}</div>`;

            if (qType === 'menjodohkan') {
                const leftItems = question.left_items || {};
                const rightItems = question.right_items || {};
                const rightKeys = Object.keys(rightItems).sort();

                bodyHtml += `<div class="matching-workspace">`;
                bodyHtml += `<div class="matching-pairs-list">`;

                Object.keys(leftItems).forEach((leftKey) => {
                    bodyHtml += `
                        <div class="matching-row">
                            <div class="matching-left">
                                <span class="matching-num">${this.escapeHtml(leftKey)}.</span>
                                <span>${this.sanitizeHtml(leftItems[leftKey])}</span>
                            </div>
                            <div class="matching-arrow">${this.icon('arrow-right', 'ai-soal-icon-sm')}</div>
                            <div class="matching-select-wrap">
                                <select class="matching-select" data-question-id="${qId}" data-left-key="${this.escapeHtml(leftKey)}">
                                    <option value="">-- Pilih Pasangan --</option>
                                    ${rightKeys.map((rk) => `<option value="${this.escapeHtml(rk)}">${this.escapeHtml(rk)}. ${this.escapeHtml($('<div>').html(this.sanitizeHtml(rightItems[rk])).text())}</option>`).join('')}
                                </select>
                            </div>
                        </div>`;
                });

                bodyHtml += `</div>`;
                bodyHtml += `<div class="matching-reference-box"><strong>Pilihan Pasangan (Kolom Kanan):</strong><ul>`;
                rightKeys.forEach((rk) => {
                    bodyHtml += `<li><strong>${this.escapeHtml(rk)}.</strong> ${this.sanitizeHtml(rightItems[rk])}</li>`;
                });
                bodyHtml += `</ul></div></div>`;
            } else if (qType === 'pilihan-ganda-kompleks') {
                const options = question.options || {};
                const optionKeys = Object.keys(options).sort();
                bodyHtml += `<p class="question-hint">${this.icon('target', 'ai-soal-icon-sm')} Pilih semua jawaban yang benar (bisa lebih dari satu).</p>`;
                bodyHtml += `<ul class="options options-multiple">`;
                optionKeys.forEach((key) => {
                    bodyHtml += `
                        <li class="option">
                            <label>
                                <input type="checkbox" name="question_${qId}[]" value="${this.escapeHtml(key)}" data-question-id="${qId}">
                                <span class="option-key-badge">${this.escapeHtml(key)}</span>
                                <span class="option-text">${this.sanitizeHtml(options[key])}</span>
                            </label>
                        </li>`;
                });
                bodyHtml += `</ul>`;
            } else {
                // pilihan-ganda & benar-salah
                const options = question.options || {};
                const optionKeys = Object.keys(options).sort();
                bodyHtml += `<ul class="options">`;
                optionKeys.forEach((key) => {
                    bodyHtml += `
                        <li class="option">
                            <label>
                                <input type="radio" name="question_${qId}" value="${this.escapeHtml(key)}" data-question-id="${qId}">
                                <span class="option-key-badge">${this.escapeHtml(key)}</span>
                                <span class="option-text">${this.sanitizeHtml(options[key])}</span>
                            </label>
                        </li>`;
                });
                bodyHtml += `</ul>`;
            }

            bodyHtml += `<div class="practice-feedback" id="practice-feedback-${qId}" style="display: none;"></div>`;

            return `
                <div class="question ${isPremium ? 'enhanced-question' : ''}"
                     id="question-${qNum}"
                     data-question-id="${qId}"
                     data-question-type="${this.escapeHtml(qType)}"
                     style="display: none;">
                    <div class="question-top-meta">
                        <span class="question-number">Soal ${qNum} dari ${totalQuestions}</span>
                        <span class="question-type-pill">${this.escapeHtml(typeBadges[qType] || 'Pilihan Ganda')}</span>
                    </div>
                    ${bodyHtml}
                </div>`;
        }

        applySavedAnswersToDom() {
            Object.keys(this.userAnswers).forEach((qId) => {
                const ans = this.userAnswers[qId];
                const $q = $(`.question[data-question-id="${qId}"]`);
                const qType = $q.data('question-type');

                if (qType === 'menjodohkan' && ans && typeof ans === 'object') {
                    Object.keys(ans).forEach((lk) => {
                        $q.find(`.matching-select[data-left-key="${lk}"]`).val(ans[lk]);
                    });
                } else if (qType === 'pilihan-ganda-kompleks' && Array.isArray(ans)) {
                    ans.forEach((val) => {
                        $q.find(`input[type="checkbox"][value="${val}"]`).prop('checked', true);
                    });
                } else if (ans) {
                    $q.find(`input[type="radio"][value="${ans}"]`).prop('checked', true);
                }

                this.syncSelectedOptionCards($q);

                if (this.checkedPractice[qId]) {
                    this.renderPracticeFeedback(qId, this.checkedPractice[qId]);
                }
            });
        }

        syncSelectedOptionCards($q) {
            $q.find('.option label').removeClass('is-selected');
            $q.find('.option input:checked').each((_, el) => {
                $(el).closest('label').addClass('is-selected');
            });
        }

        /* =========================================================
           NAVIGATION, FLAGGING, & ANSWER TRACKING
        ========================================================= */

        showQuestion(index) {
            const $questions = $('#quiz-question-container .question');
            if (!$questions.length) return;

            $questions.hide().removeClass('active');
            const $active = $questions.eq(index);
            $active.show().addClass('active');

            this.currentQuestionIndex = index;
            $('#current-question').text(index + 1);

            const qId = parseInt($active.data('question-id'), 10);
            const isFlagged = this.flaggedQuestions.has(qId);
            $('#btn-flag-question')
                .toggleClass('is-flagged', isFlagged)
                .html(`${this.icon('flag')} ${isFlagged ? 'Ditandai' : 'Ragu-ragu'}`);

            this.updateNavigationButtons();
            this.updateNavigatorStates();

            const containerOffset = $('#quiz-question-container').offset();
            if (containerOffset) {
                $('html, body').animate({ scrollTop: Math.max(0, containerOffset.top - 30) }, 220);
            }
        }

        goToPreviousQuestion() {
            if (this.currentQuestionIndex > 0) {
                this.showQuestion(this.currentQuestionIndex - 1);
            }
        }

        goToNextQuestion() {
            const total = $('#quiz-question-container .question').length;
            if (this.currentQuestionIndex < total - 1) {
                this.showQuestion(this.currentQuestionIndex + 1);
            }
        }

        updateNavigationButtons() {
            const total = $('#quiz-question-container .question').length;
            $('.btn-prev').prop('disabled', this.currentQuestionIndex === 0);
            $('.btn-next').prop('disabled', this.currentQuestionIndex >= total - 1);
            $('.btn-submit-quiz').toggle(this.currentQuestionIndex === total - 1);
        }

        toggleFlagCurrentQuestion() {
            const $active = $('#quiz-question-container .question').eq(this.currentQuestionIndex);
            const qId = parseInt($active.data('question-id'), 10);
            if (!qId) return;

            if (this.flaggedQuestions.has(qId)) {
                this.flaggedQuestions.delete(qId);
            } else {
                this.flaggedQuestions.add(qId);
            }

            const isFlagged = this.flaggedQuestions.has(qId);
            $('#btn-flag-question')
                .toggleClass('is-flagged', isFlagged)
                .html(`${this.icon('flag')} ${isFlagged ? 'Ditandai' : 'Ragu-ragu'}`);

            this.updateNavigatorStates();
            this.persistSession();
        }

        handleRadioChange(e) {
            const $input = $(e.target);
            const qId = parseInt($input.data('question-id'), 10);
            this.userAnswers[qId] = $input.val();
            this.syncSelectedOptionCards($input.closest('.question'));
            this.afterAnswerUpdated();
        }

        handleCheckboxChange(e) {
            const $input = $(e.target);
            const qId = parseInt($input.data('question-id'), 10);
            const $q = $input.closest('.question');
            const selected = [];
            $q.find('input[type="checkbox"]:checked').each((_, el) => {
                selected.push($(el).val());
            });
            if (selected.length > 0) {
                this.userAnswers[qId] = selected;
            } else {
                delete this.userAnswers[qId];
            }
            this.syncSelectedOptionCards($q);
            this.afterAnswerUpdated();
        }

        handleMatchingChange(e) {
            const $select = $(e.target);
            const qId = parseInt($select.data('question-id'), 10);
            const $q = $select.closest('.question');
            const map = {};
            let hasAny = false;
            $q.find('.matching-select').each((_, el) => {
                const lk = $(el).data('left-key');
                const val = $(el).val();
                if (val) {
                    map[lk] = val;
                    hasAny = true;
                }
            });
            if (hasAny) {
                this.userAnswers[qId] = map;
            } else {
                delete this.userAnswers[qId];
            }
            this.afterAnswerUpdated();
        }

        afterAnswerUpdated() {
            this.updateNavigatorStates();
            this.updateProgressBar();
            this.persistSession();
        }

        isQuestionAnswered(qId) {
            const ans = this.userAnswers[qId];
            if (!ans) return false;
            if (Array.isArray(ans)) return ans.length > 0;
            if (typeof ans === 'object') {
                const $q = $(`.question[data-question-id="${qId}"]`);
                const expectedCount = $q.find('.matching-select').length;
                return Object.keys(ans).length >= expectedCount && expectedCount > 0;
            }
            return String(ans).trim() !== '';
        }

        updateNavigatorStates() {
            $('.nav-q-btn').each((idx, btn) => {
                const $btn = $(btn);
                const qId = parseInt($btn.data('question-id'), 10);
                const answered = this.isQuestionAnswered(qId);
                const flagged = this.flaggedQuestions.has(qId);
                const practiceRes = this.checkedPractice[qId];

                $btn.removeClass('is-current is-answered is-flagged is-correct is-wrong');
                if (idx === this.currentQuestionIndex) $btn.addClass('is-current');
                if (flagged) $btn.addClass('is-flagged');
                else if (answered) $btn.addClass('is-answered');

                if (practiceRes) {
                    $btn.addClass(practiceRes.is_correct ? 'is-correct' : 'is-wrong');
                }
            });
        }

        updateProgressBar() {
            const questions = this.quizData ? this.quizData.questions : [];
            const total = questions.length || 1;
            let answeredCount = 0;
            questions.forEach((q) => {
                if (this.isQuestionAnswered(q.id)) answeredCount++;
            });

            const pct = Math.round((answeredCount / total) * 100);
            $('#quiz-progress-fill').css('width', `${pct}%`);
            $('#quiz-progress-summary').text(`${answeredCount} / ${total} terjawab (${pct}%)`);

            // Update sidebar live counters
            const flaggedCount = this.flaggedQuestions.size;
            const remainingCount = Math.max(0, total - answeredCount);
            $('#stat-answered').text(answeredCount);
            $('#stat-flagged').text(flaggedCount);
            $('#stat-remaining').text(remainingCount);

            // Gentle motivational strip
            let motivIcon = 'sparkles';
            let motiv = 'Tarik napas dalam, baca setiap soal dengan teliti. Kamu pasti bisa!';
            if (pct === 100) {
                motivIcon = 'target';
                motiv = flaggedCount > 0
                    ? `Semua soal terisi! Cek ${flaggedCount} soal yang masih ditandai ragu-ragu sebelum mengumpulkan.`
                    : 'Hebat, semua soal sudah terisi! Periksa ulang sekali lagi lalu kumpulkan jawabanmu.';
            } else if (pct >= 75) {
                motivIcon = 'star';
                motiv = 'Sedikit lagi selesai! Jaga fokusmu hingga soal terakhir.';
            } else if (pct >= 50) {
                motivIcon = 'flame';
                motiv = 'Setengah perjalanan terlewati! Tetap tenang dan kerjakan dengan teliti.';
            } else if (pct >= 25) {
                motivIcon = 'zap';
                motiv = 'Langkah yang bagus! Pertahankan konsentrasi dan terus lanjutkan.';
            }
            $('#quiz-motivation-strip').html(`${this.icon(motivIcon, 'ai-soal-icon-accent')} <span id="quiz-motivation-text">${this.escapeHtml(motiv)}</span>`);
        }

        toggleFocusMode(forceState) {
            const nextState = typeof forceState === 'boolean' ? forceState : !this.isFocusMode;
            this.isFocusMode = nextState;

            $('#ai-soal-quiz-workspace').toggleClass('is-focus-mode', nextState);
            $('body').toggleClass('ai-soal-no-scroll', nextState);
            $('#btn-toggle-focus')
                .toggleClass('is-active', nextState)
                .attr('aria-pressed', nextState ? 'true' : 'false')
                .html(nextState ? `${this.icon('x')} Keluar Fokus` : `${this.icon('target')} Mode Fokus`);
        }

        handleFontSizeChange(e) {
            const size = $(e.currentTarget).data('size') || 'md';
            this.applyFontSize(size);
            try {
                window.localStorage.setItem('ai_soal_edu_font_size', size);
            } catch (err) {
                // ignore
            }
        }

        restoreFontSizePreference() {
            try {
                const saved = window.localStorage.getItem('ai_soal_edu_font_size');
                if (saved && ['sm', 'md', 'lg'].includes(saved)) {
                    this.applyFontSize(saved);
                }
            } catch (err) {
                // ignore
            }
        }

        applyFontSize(size) {
            $('#quiz-question-container')
                .removeClass('font-size-sm font-size-md font-size-lg')
                .addClass(`font-size-${size}`);
            $('.btn-font-size').removeClass('is-active');
            $(`.btn-font-size[data-size="${size}"]`).addClass('is-active');
        }

        /* =========================================================
           TIMER / STOPWATCH (NON-BLOCKING ALERTS)
        ========================================================= */

        calculateQuizTime(isPremium) {
            const customMinutes = parseInt(this.cfg.default_timer_minutes, 10) || 0;
            if (customMinutes > 0) {
                return customMinutes * 60;
            }

            const totalQuestions = this.quizData.questions.length;
            const jenjang = this.quizMeta.jenjang || 'SD';
            let baseMinPerQ = 3;
            if (jenjang === 'SMP') baseMinPerQ = 4;
            else if (jenjang === 'SMA') baseMinPerQ = 5;

            let totalSeconds = totalQuestions * baseMinPerQ * 60;
            totalSeconds = Math.max(15 * 60, Math.min(60 * 60, totalSeconds));

            if (isPremium) {
                totalSeconds = Math.min(60 * 60, Math.floor(totalSeconds * 1.25));
            }
            return totalSeconds;
        }

        startClock() {
            const isPractice = this.quizMeta.mode === 'latihan';
            this.updateClockDisplay(isPractice);

            this.timer = setInterval(() => {
                this.elapsedSeconds++;

                if (isPractice) {
                    this.updateClockDisplay(true);
                    if (this.elapsedSeconds % 10 === 0) {
                        this.persistSession();
                    }
                    return;
                }

                this.timeLeft--;
                if (this.timeLeft <= 0) {
                    this.handleTimeUp();
                    return;
                }

                this.updateClockDisplay(false);

                if (this.timeLeft <= 300 && !this.warned5Min) {
                    this.warned5Min = true;
                    $('#quiz-timer').addClass('warning');
                    this.showBannerAlert('Sisa waktu kurang dari 5 menit! Periksa kembali jawaban Anda.', 'warning');
                }
                if (this.timeLeft <= 60 && !this.warned1Min) {
                    this.warned1Min = true;
                    $('#quiz-timer').addClass('critical');
                    this.showBannerAlert('1 menit terakhir! Segera pastikan semua soal terisi.', 'critical');
                }

                if (this.elapsedSeconds % 10 === 0) {
                    this.persistSession();
                }
            }, 1000);
        }

        updateClockDisplay(isPractice) {
            const val = isPractice ? this.elapsedSeconds : Math.max(0, this.timeLeft);
            const mins = Math.floor(val / 60);
            const secs = val % 60;
            const formatted = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
            const label = isPractice ? 'Waktu Berjalan' : 'Sisa Waktu';
            $('#quiz-timer-text').text(`${label}: ${formatted}`);
        }

        showBannerAlert(message, level = 'warning') {
            const ic = level === 'critical' ? this.icon('alert-triangle') : this.icon('clock');
            $('#quiz-banner-alert')
                .removeClass('is-warning is-critical')
                .addClass(level === 'critical' ? 'is-critical' : 'is-warning')
                .html(`${ic} <span>${this.escapeHtml(message)}</span>`)
                .slideDown(200);
        }

        handleTimeUp() {
            clearInterval(this.timer);
            this.showBannerAlert(this.strings.time_up || 'Waktu habis! Mengumpulkan jawaban...', 'critical');
            this.submitQuiz();
        }

        /* =========================================================
           PRACTICE MODE: CHECK SINGLE ANSWER
        ========================================================= */

        handleCheckPracticeAnswer() {
            const $active = $('#quiz-question-container .question').eq(this.currentQuestionIndex);
            const qId = parseInt($active.data('question-id'), 10);
            const answer = this.userAnswers[qId];

            if (!this.isQuestionAnswered(qId)) {
                alert('Silakan pilih atau lengkapi jawaban untuk soal ini terlebih dahulu.');
                return;
            }

            const $btn = $('#btn-check-practice');
            const origText = $btn.html();
            $btn.prop('disabled', true).text('Memeriksa...');

            $.ajax({
                url: this.cfg.ajax_url,
                type: 'POST',
                data: {
                    action: 'check_practice_answer',
                    nonce: this.cfg.nonce,
                    session_id: this.sessionId,
                    session_token: this.sessionToken,
                    question_id: qId,
                    answer: answer
                },
                success: (res) => {
                    if (res && res.success) {
                        this.checkedPractice[qId] = res.data;
                        this.renderPracticeFeedback(qId, res.data);
                        this.updateNavigatorStates();
                        this.persistSession();
                    } else {
                        alert((res && res.data && res.data.message) || 'Gagal memeriksa jawaban.');
                    }
                },
                error: () => {
                    alert('Gagal menghubungi server.');
                },
                complete: () => {
                    $btn.prop('disabled', false).html(origText);
                }
            });
        }

        renderPracticeFeedback(qId, data) {
            const $box = $(`#practice-feedback-${qId}`);
            let statusClass = 'feedback-wrong';
            let statusLabel = `${this.icon('x-circle')} Jawaban Kurang Tepat`;
            if (data.is_correct) {
                statusClass = 'feedback-correct';
                statusLabel = `${this.icon('check-circle')} Jawaban Benar!`;
            } else if (data.is_partial) {
                statusClass = 'feedback-partial';
                statusLabel = `${this.icon('circle-partial')} Sebagian Benar`;
            }

            let correctStr = '';
            if (data.type === 'menjodohkan' && data.correct_matches) {
                correctStr = Object.keys(data.correct_matches)
                    .map((lk) => `${this.escapeHtml(lk)} ${this.icon('arrow-right', 'ai-soal-icon-xs')} ${this.escapeHtml(data.correct_matches[lk])}`)
                    .join(', ');
            } else if (Array.isArray(data.correct_answer)) {
                correctStr = this.escapeHtml(data.correct_answer.join(', '));
            } else if (data.correct_answer) {
                correctStr = this.escapeHtml(data.correct_answer);
            }

            const html = `
                <div class="practice-feedback-card ${statusClass}">
                    <div class="feedback-status">${statusLabel}</div>
                    ${correctStr ? `<div class="feedback-key"><strong>Kunci Jawaban:</strong> ${correctStr}</div>` : ''}
                    ${data.explanation ? `<div class="feedback-exp"><strong>Pembahasan:</strong><br>${this.sanitizeHtml(data.explanation)}</div>` : ''}
                </div>`;

            $box.html(html).slideDown(180);
            this.renderMath($box[0]);
        }

        /* =========================================================
           SUBMIT QUIZ & SHOW RESULTS / BREAKDOWN
        ========================================================= */

        handleQuizSubmit() {
            if (this.quizCompleted && this.lastResultData) {
                this.showResultsModal(this.lastResultData, this.lastResultOpts);
                return;
            }

            const total = this.quizData ? this.quizData.questions.length : 0;
            const answered = this.quizData
                ? this.quizData.questions.filter((q) => this.isQuestionAnswered(q.id)).length
                : 0;

            let msg = this.strings.confirm_submit || 'Apakah Anda yakin ingin mengakhiri kuis?';
            if (answered < total) {
                msg = `Baru ${answered} dari ${total} soal yang dijawab lengkap. Tetap kumpulkan sekarang?`;
            }

            if (confirm(msg)) {
                this.submitQuiz();
            }
        }

        submitQuiz() {
            if (this.isSubmitting) return;
            this.isSubmitting = true;
            clearInterval(this.timer);

            const isPremium = this.quizMeta.isPremium;
            this.showQuizLoading(
                isPremium
                    ? 'Menyimpan hasil & menyusun AI Review personal Anda...'
                    : 'Menghitung skor & menyiapkan pembahasan...'
            );

            $.ajax({
                url: this.cfg.ajax_url,
                type: 'POST',
                data: {
                    action: 'save_quiz_result',
                    nonce: this.cfg.nonce,
                    session_id: this.sessionId,
                    session_token: this.sessionToken,
                    jawaban_siswa: this.userAnswers,
                    durasi_detik: this.elapsedSeconds
                },
                success: (response) => {
                    if (response && response.success) {
                        this.clearSavedSession();
                        if (isPremium && this.isLoggedIn) {
                            this.generatePerformanceAIReview(response.data);
                        } else {
                            this.hideQuizLoading();
                            this.showResultsModal(response.data, {
                                isPremium: false,
                                initialAiReview: this.quizMeta.initialAiReview
                            });
                        }
                    } else {
                        this.hideQuizLoading();
                        alert((response && response.data && response.data.message) || this.strings.error);
                        this.isSubmitting = false;
                    }
                },
                error: () => {
                    this.hideQuizLoading();
                    alert(this.strings.error || 'Gagal menyimpan hasil. Silakan coba lagi.');
                    this.isSubmitting = false;
                }
            });
        }

        generatePerformanceAIReview(resultData) {
            $.ajax({
                url: this.cfg.ajax_url,
                type: 'POST',
                data: {
                    action: 'generate_performance_ai_review',
                    nonce: this.cfg.nonce,
                    session_id: this.sessionId,
                    session_token: this.sessionToken,
                    result_id: resultData.result_id,
                    jawaban_siswa: this.userAnswers
                },
                success: (res) => {
                    if (res && res.success && res.data.ai_review) {
                        resultData.ai_review = res.data.ai_review;
                    } else {
                        resultData.ai_review = this.quizMeta.initialAiReview || '';
                    }
                    this.hideQuizLoading();
                    this.showResultsModal(resultData, { isPremium: true });
                },
                error: () => {
                    resultData.ai_review = this.quizMeta.initialAiReview || '';
                    this.hideQuizLoading();
                    this.showResultsModal(resultData, { isPremium: true });
                }
            });
        }

        handleOnDemandAIReview(e) {
            const $btn = $(e.currentTarget);
            const resultId = parseInt($btn.data('result-id'), 10);
            if (!this.sessionId) return;

            $btn.prop('disabled', true).html(`${this.icon('bot')} Sedang menganalisis...`);

            $.ajax({
                url: this.cfg.ajax_url,
                type: 'POST',
                data: {
                    action: 'generate_performance_ai_review',
                    nonce: this.cfg.nonce,
                    session_id: this.sessionId,
                    session_token: this.sessionToken,
                    result_id: resultId,
                    jawaban_siswa: this.userAnswers
                },
                success: (res) => {
                    if (res && res.success && res.data.ai_review) {
                        const html = this.renderDetailedAnalysis(res.data.skor, res.data.ai_review);
                        $('#on-demand-ai-review-container').html(html);
                        this.renderMath(document.getElementById('on-demand-ai-review-container'));
                        $btn.remove();
                    } else {
                        alert((res && res.data && res.data.message) || 'Gagal membuat AI Review.');
                        $btn.prop('disabled', false).html(`${this.icon('bot')} Analisis AI Terhadap Jawaban Saya`);
                    }
                },
                error: () => {
                    alert('Gagal menghubungi server.');
                    $btn.prop('disabled', false).html(`${this.icon('bot')} Analisis AI Terhadap Jawaban Saya`);
                }
            });
        }

        showResultsModal(data, opts = {}) {
            $('#results-modal').remove();
            if (this.isFocusMode) {
                this.toggleFocusMode(false);
            }

            const isPremium = Boolean(opts.isPremium || data.ai_review);
            const isHistory = Boolean(opts.isHistory);
            if (!isHistory) {
                this.quizCompleted = true;
                this.lastResultData = data;
                this.lastResultOpts = opts;
                $('.btn-submit-quiz, #btn-submit-sidebar').html(`${this.icon('bar-chart')} Lihat Hasil &amp; Pembahasan`);
                $('#quiz-question-container input, #quiz-question-container select').prop('disabled', true);
            }
            const aiReview = data.ai_review || '';
            const durasi = parseInt(data.durasi_detik, 10) || 0;
            const durasiStr = durasi > 0 ? `${Math.floor(durasi / 60)}m ${durasi % 60}d` : '-';

            const canRequestAiReview = !isHistory && !aiReview && this.isLoggedIn && this.sessionId;

            const modalHtml = `
                <div class="modal show" id="results-modal" role="dialog" aria-modal="true">
                    <div class="modal-content ${isPremium ? 'premium-modal' : 'results-wide-modal'}">
                        <div class="modal-header">
                            <h2>${isHistory ? `${this.icon('history', 'ai-soal-icon-lg')} Detail Riwayat Kuis` : (isPremium ? `${this.icon('award', 'ai-soal-icon-lg')} Hasil Kuis &amp; Analisis AI` : `${this.icon('bar-chart', 'ai-soal-icon-lg')} Hasil Kuis`)}</h2>
                            <div class="score-display">${this.escapeHtml(data.skor)}/100</div>
                        </div>
                        <div class="modal-body">
                            <div class="result-summary">
                                <div class="result-item">
                                    <span class="result-label">Status Performa:</span>
                                    <span class="result-value">${this.getPerformanceStatus(data.skor)}</span>
                                </div>
                                <div class="result-item">
                                    <span class="result-label">Benar Sempurna:</span>
                                    <span class="result-value">${this.escapeHtml(data.correct_count ?? 0)} / ${this.escapeHtml(data.total_questions ?? 0)} soal</span>
                                </div>
                                ${data.partial_count > 0 ? `
                                <div class="result-item">
                                    <span class="result-label">Sebagian Benar:</span>
                                    <span class="result-value">${this.escapeHtml(data.partial_count)} soal</span>
                                </div>` : ''}
                                <div class="result-item">
                                    <span class="result-label">Waktu Pengerjaan:</span>
                                    <span class="result-value">${this.escapeHtml(durasiStr)}</span>
                                </div>
                            </div>

                            ${this.generatePersonalizedLearningAnalysis(data.skor)}

                            ${this.renderWrongEvaluationPanel(data)}

                            ${aiReview ? this.renderDetailedAnalysis(data.skor, aiReview) : ''}

                            ${canRequestAiReview ? `
                                <div id="on-demand-ai-review-container" style="margin: 15px 0; text-align: center;">
                                    <button type="button" class="btn-premium-ai-review" id="btn-request-ai-review" data-result-id="${this.escapeHtml(data.result_id || 0)}" style="margin: 0 auto;">
                                        ${this.icon('bot')} Analisis AI Terhadap Jawaban Saya
                                    </button>
                                </div>
                            ` : ''}

                            ${this.renderBreakdownHtml(data.breakdown || [])}

                            <div class="modal-actions">
                                <button type="button" class="btn-print-results">${this.icon('printer')} Cetak Hasil &amp; Pembahasan</button>
                                ${!isHistory ? `<button type="button" class="btn-generate-new">${$('.ai-soal-edu-form').length ? `${this.icon('refresh')} Buat Kuis Baru` : `${this.icon('arrow-left')} Kembali ke Riwayat`}</button>` : ''}
                                <button type="button" class="btn-close-modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>`;

            $('body').append(modalHtml);
            this.renderMath(document.getElementById('results-modal'));
        }

        renderWrongEvaluationPanel(data) {
            const breakdown = Array.isArray(data.breakdown) ? data.breakdown : [];
            if (breakdown.length === 0) return '';

            const wrongItems = breakdown.filter((item) => !item.is_correct);
            if (wrongItems.length === 0) {
                return `
                    <div class="wrong-evaluation-panel is-perfect">
                        <h4>${this.icon('check-circle')} Evaluasi Jawaban</h4>
                        <p>Semua <strong>${breakdown.length}</strong> soal terjawab dengan benar sempurna! Tidak ada soal salah yang perlu diulang.</p>
                    </div>`;
            }

            const typeLabels = {
                'pilihan-ganda': 'Pilihan Ganda',
                'benar-salah': 'Benar / Salah',
                'menjodohkan': 'Menjodohkan',
                'pilihan-ganda-kompleks': 'Pilihan Ganda Kompleks'
            };

            const wrongByType = data.wrong_by_type || {};
            const typeSummaryParts = Object.keys(wrongByType).map((t) => `${typeLabels[t] || t}: ${wrongByType[t]}`);
            const unanswered = parseInt(data.unanswered_count, 10) || 0;
            const sessId = data.session_id || this.sessionId || 0;
            const resId = data.result_id || 0;

            let listHtml = '<div class="wrong-list">';
            wrongItems.forEach((item) => {
                const origIndex = breakdown.indexOf(item) + 1;
                const statusBadge = item.is_unanswered
                    ? '<span class="wrong-pill is-empty">Belum Dijawab</span>'
                    : (item.is_partial ? '<span class="wrong-pill is-partial">Sebagian Benar</span>' : '<span class="wrong-pill is-wrong">Salah</span>');

                listHtml += `
                    <div class="wrong-eval-card">
                        <div class="wrong-eval-head">
                            <strong>Soal #${origIndex} (${this.escapeHtml(typeLabels[item.type] || item.type)})</strong>
                            ${statusBadge}
                        </div>
                        <div class="wrong-eval-q">${this.sanitizeHtml(item.question)}</div>
                        ${item.mistake_note ? `<div class="wrong-eval-note">${this.icon('search', 'ai-soal-icon-sm')} <strong>Catatan Kesalahan:</strong> ${this.escapeHtml(item.mistake_note)}</div>` : ''}
                        <div class="wrong-eval-compare">
                            <span><strong>Jawaban Anda:</strong> ${this.formatBreakdownAnswer(item, item.user_answer)}</span>
                            <span><strong>Kunci Benar:</strong> ${this.formatBreakdownCorrect(item)}</span>
                        </div>
                        ${item.explanation ? `<div class="wrong-eval-exp">${this.icon('lightbulb', 'ai-soal-icon-sm')} <strong>Pembahasan:</strong> ${this.sanitizeHtml(item.explanation)}</div>` : ''}
                    </div>`;
            });
            listHtml += '</div>';

            return `
                <div class="wrong-evaluation-panel">
                    <div class="wrong-eval-header">
                        <div>
                            <h4>${this.icon('target')} Evaluasi Soal Salah untuk Dipelajari Kembali</h4>
                            <p class="wrong-eval-meta">
                                Terdapat <strong>${wrongItems.length} soal</strong> yang perlu dipelajari ulang${unanswered > 0 ? ` (${unanswered} belum dijawab)` : ''}.
                                ${typeSummaryParts.length ? `<br><small>Sebaran tipe: ${this.escapeHtml(typeSummaryParts.join(' • '))}</small>` : ''}
                            </p>
                        </div>
                        <button type="button"
                                class="btn-start-remedial"
                                id="btn-start-remedial"
                                data-session-id="${this.escapeHtml(sessId)}"
                                data-result-id="${this.escapeHtml(resId)}">
                            ${this.icon('repeat')} Kerjakan Ulang Soal Salah (${wrongItems.length})
                        </button>
                    </div>
                    ${listHtml}
                </div>`;
        }

        handleBreakdownFilter(e) {
            const $btn = $(e.currentTarget);
            const filter = $btn.data('filter');
            $('.breakdown-filter-btn').removeClass('is-active');
            $btn.addClass('is-active');

            if (filter === 'wrong') {
                $('.review-breakdown .review-item.badge-correct').hide();
                $('.review-breakdown .review-item:not(.badge-correct)').show();
            } else {
                $('.review-breakdown .review-item').show();
            }
        }

        handleStartRemedialQuiz(e) {
            const $btn = $(e.currentTarget);
            const sessionId = parseInt($btn.data('session-id'), 10) || this.sessionId || 0;
            const resultId = parseInt($btn.data('result-id'), 10) || 0;

            if ($btn.prop('disabled')) return;
            const origText = $btn.html();
            $btn.prop('disabled', true).text('Menyiapkan latihan ulang...');

            $.ajax({
                url: this.cfg.ajax_url,
                type: 'POST',
                data: {
                    action: 'start_remedial_quiz',
                    nonce: this.cfg.nonce,
                    session_id: sessionId,
                    session_token: this.sessionToken || '',
                    result_id: resultId,
                    jawaban_siswa: this.userAnswers
                },
                success: (res) => {
                    if (res && res.success) {
                        this.closeModal();
                        this.startQuizSession(res.data, false);
                    } else {
                        alert((res && res.data && res.data.message) || 'Gagal memulai latihan ulang.');
                        $btn.prop('disabled', false).html(origText);
                    }
                },
                error: () => {
                    alert('Gagal menghubungi server.');
                    $btn.prop('disabled', false).html(origText);
                }
            });
        }

        renderBreakdownHtml(breakdown) {
            if (!Array.isArray(breakdown) || breakdown.length === 0) {
                return '';
            }

            const wrongCount = breakdown.filter((i) => !i.is_correct).length;

            let html = `
                <div class="review-breakdown">
                    <div class="breakdown-header-row">
                        <h4>${this.icon('book-open')} Semua Soal &amp; Pembahasan Lengkap</h4>
                        <div class="breakdown-filters">
                            <button type="button" class="breakdown-filter-btn is-active" data-filter="all">Semua (${breakdown.length})</button>
                            <button type="button" class="breakdown-filter-btn" data-filter="wrong">Salah / Belum Dijawab (${wrongCount})</button>
                        </div>
                    </div>`;

            breakdown.forEach((item, idx) => {
                const badgeClass = item.is_correct ? 'badge-correct' : (item.is_partial ? 'badge-partial' : 'badge-wrong');
                const badgeIcon = item.is_correct
                    ? this.icon('check', 'ai-soal-icon-xs')
                    : (item.is_partial ? this.icon('circle-partial', 'ai-soal-icon-xs') : (item.is_unanswered ? '' : this.icon('x', 'ai-soal-icon-xs')));
                const badgeText = item.is_correct ? 'Benar' : (item.is_partial ? 'Sebagian Benar' : (item.is_unanswered ? 'Belum Dijawab' : 'Salah'));

                const userAnsText = this.formatBreakdownAnswer(item, item.user_answer);
                const correctAnsText = this.formatBreakdownCorrect(item);

                html += `
                    <div class="review-item ${badgeClass}">
                        <div class="review-item-head">
                            <strong>Soal ${idx + 1}</strong>
                            <span class="review-badge ${badgeClass}">${badgeIcon} ${badgeText}</span>
                        </div>
                        ${item.passage ? `<div class="review-passage">${this.sanitizeHtml(item.passage)}</div>` : ''}
                        <div class="review-question">${this.sanitizeHtml(item.question)}</div>
                        ${item.mistake_note ? `<div class="review-mistake-note">${this.icon('search', 'ai-soal-icon-sm')} ${this.escapeHtml(item.mistake_note)}</div>` : ''}
                        <div class="review-answers">
                            <div><strong>Jawaban Anda:</strong> ${userAnsText}</div>
                            <div><strong>Kunci Jawaban:</strong> ${correctAnsText}</div>
                        </div>
                        ${item.explanation ? `<div class="review-explanation"><strong>Pembahasan:</strong> ${this.sanitizeHtml(item.explanation)}</div>` : ''}
                    </div>`;
            });

            html += `</div>`;
            return html;
        }

        formatBreakdownAnswer(item, ans) {
            if (!ans || (Array.isArray(ans) && ans.length === 0) || (typeof ans === 'object' && Object.keys(ans).length === 0)) {
                return '<em>Tidak dijawab</em>';
            }
            if (item.type === 'menjodohkan' && typeof ans === 'object') {
                return Object.keys(ans).map((lk) => `${this.escapeHtml(lk)} ${this.icon('arrow-right', 'ai-soal-icon-xs')} ${this.escapeHtml(ans[lk])}`).join(' | ');
            }
            if (Array.isArray(ans)) {
                return ans.map((k) => {
                    const optText = item.options && item.options[k] ? ` (${this.sanitizeHtml(item.options[k])})` : '';
                    return `<strong>${this.escapeHtml(k)}</strong>${optText}`;
                }).join('; ');
            }
            const k = String(ans);
            const optText = item.options && item.options[k] ? ` — ${this.sanitizeHtml(item.options[k])}` : '';
            return `<strong>${this.escapeHtml(k)}</strong>${optText}`;
        }

        formatBreakdownCorrect(item) {
            if (item.type === 'menjodohkan' && item.correct_matches) {
                return Object.keys(item.correct_matches).map((lk) => {
                    const rk = item.correct_matches[lk];
                    const lText = item.left_items && item.left_items[lk] ? this.sanitizeHtml(item.left_items[lk]) : this.escapeHtml(lk);
                    const rText = item.right_items && item.right_items[rk] ? this.sanitizeHtml(item.right_items[rk]) : this.escapeHtml(rk);
                    return `${this.escapeHtml(lk)}. ${lText} ${this.icon('arrow-right', 'ai-soal-icon-xs')} ${this.escapeHtml(rk)}. ${rText}`;
                }).join(' | ');
            }
            if (Array.isArray(item.correct_answer)) {
                return item.correct_answer.map((k) => {
                    const optText = item.options && item.options[k] ? ` (${this.sanitizeHtml(item.options[k])})` : '';
                    return `<strong>${this.escapeHtml(k)}</strong>${optText}`;
                }).join('; ');
            }
            const k = String(item.correct_answer || '-');
            const optText = item.options && item.options[k] ? ` — ${this.sanitizeHtml(item.options[k])}` : '';
            return `<strong>${this.escapeHtml(k)}</strong>${optText}`;
        }

        getPerformanceStatus(score) {
            if (score >= 90) return `${this.icon('award')} Sempurna — Luar Biasa!`;
            if (score >= 80) return `${this.icon('star')} Sangat Baik — Hebat!`;
            if (score >= 70) return `${this.icon('check-circle')} Baik — Lulus!`;
            if (score >= 60) return `${this.icon('alert-triangle')} Cukup — Perlu Latihan Lebih`;
            if (score >= 50) return `${this.icon('book-open')} Perlu Belajar Lagi`;
            return `${this.icon('graduation-cap')} Mari Belajar Bersama`;
        }

        generatePersonalizedLearningAnalysis(score) {
            if (score >= 80) {
                return `
                    <div class="learning-feedback excellent">
                        <h4>${this.icon('star')} Ringkasan Evaluasi</h4>
                        <p>Pemahaman Anda sudah sangat baik! Coba tingkatkan ke level <strong>Sulit / HOTS</strong> untuk tantangan lebih tinggi.</p>
                    </div>`;
            }
            if (score >= 60) {
                return `
                    <div class="learning-feedback good">
                        <h4>${this.icon('trending-up')} Ringkasan Evaluasi</h4>
                        <p>Dasar konsep sudah cukup baik. Perhatikan kembali pembahasan pada soal yang masih keliru di bawah ini.</p>
                    </div>`;
            }
            return `
                <div class="learning-feedback needs-improvement">
                    <h4>${this.icon('graduation-cap')} Ringkasan Evaluasi</h4>
                    <p>Jangan berkecil hati! Pelajari setiap pembahasan di bawah, lalu coba ulangi latihan menggunakan <strong>Mode Latihan</strong>.</p>
                </div>`;
        }

        renderDetailedAnalysis(score, aiReview) {
            if (!aiReview) return '';
            return `
                <div class="ai-detailed-analysis">
                    <h4>${this.icon('bot')} AI Review &amp; Analisis Pembelajaran</h4>
                    <div class="ai-review-content">${this.sanitizeHtml(aiReview)}</div>
                </div>`;
        }

        /* =========================================================
           HISTORY SHORTCODE HANDLER
        ========================================================= */

        handleViewHistoryDetail(e) {
            const $btn = $(e.currentTarget);
            const resultId = parseInt($btn.data('result-id'), 10);
            if (!resultId) return;

            const origText = $btn.html();
            $btn.prop('disabled', true).text('Memuat...');

            $.ajax({
                url: this.cfg.ajax_url,
                type: 'POST',
                data: {
                    action: 'get_quiz_history_detail',
                    nonce: this.cfg.nonce,
                    result_id: resultId
                },
                success: (res) => {
                    if (res && res.success) {
                        this.showResultsModal(res.data, { isHistory: true });
                    } else {
                        alert((res && res.data && res.data.message) || 'Gagal memuat riwayat.');
                    }
                },
                error: () => alert('Gagal menghubungi server.'),
                complete: () => $btn.prop('disabled', false).html(origText)
            });
        }

        /* =========================================================
           LOCALSTORAGE PERSISTENCE & RESUME
        ========================================================= */

        persistSession() {
            if (!this.sessionId || !this.quizData) return;
            try {
                const payload = {
                    savedAt: Date.now(),
                    session_id: this.sessionId,
                    session_token: this.sessionToken,
                    questions: this.quizData.questions,
                    mode: this.quizMeta.mode,
                    jenjang: this.quizMeta.jenjang,
                    kelas: this.quizMeta.kelas,
                    mata_pelajaran_label: this.quizMeta.mapelLabel,
                    topik: this.quizMeta.topik,
                    tingkat_kesulitan: this.quizMeta.difficulty,
                    isPremium: this.quizMeta.isPremium,
                    ai_review: this.quizMeta.initialAiReview,
                    userAnswers: this.userAnswers,
                    flaggedQuestions: Array.from(this.flaggedQuestions),
                    checkedPractice: this.checkedPractice,
                    timeLeft: this.timeLeft,
                    elapsedSeconds: this.elapsedSeconds
                };
                window.localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
            } catch (e) {
                // Ignore storage quota errors
            }
        }

        checkSavedSession() {
            if (!$('.ai-soal-edu-form').length) return;
            try {
                const raw = window.localStorage.getItem(STORAGE_KEY);
                if (!raw) return;
                const saved = JSON.parse(raw);
                if (!saved || !saved.session_id || (Date.now() - saved.savedAt) > MAX_STORAGE_AGE_MS) {
                    this.clearSavedSession();
                    return;
                }
                const metaLabel = `${saved.jenjang} Kelas ${saved.kelas} — ${saved.mata_pelajaran_label || ''}`;
                $('#ai-soal-resume-meta').text(metaLabel);
                $('#ai-soal-resume-banner').slideDown(150);
            } catch (e) {
                this.clearSavedSession();
            }
        }

        resumeSavedSession() {
            try {
                const raw = window.localStorage.getItem(STORAGE_KEY);
                if (!raw) return;
                const saved = JSON.parse(raw);
                this.startQuizSession(saved, Boolean(saved.isPremium), saved);
            } catch (e) {
                this.clearSavedSession();
            }
        }

        discardSavedSession() {
            this.clearSavedSession();
            $('#ai-soal-resume-banner').slideUp(150);
        }

        clearSavedSession() {
            try {
                window.localStorage.removeItem(STORAGE_KEY);
            } catch (e) {
                // ignore
            }
        }

        /* =========================================================
           OVERLAY, MODAL, RESET, KEYBOARD
        ========================================================= */

        showQuizLoading(message) {
            $('#quiz-loading-overlay').remove();
            $('.quiz-container').append(`
                <div class="quiz-loading-overlay" id="quiz-loading-overlay">
                    <div class="loading-content">
                        <div class="loading-spinner"></div>
                        <p>${this.escapeHtml(message)}</p>
                    </div>
                </div>`);
        }

        hideQuizLoading() {
            $('#quiz-loading-overlay').remove();
        }

        closeModal() {
            $('#results-modal').remove();
        }

        returnToForm() {
            if (this.isFocusMode) {
                this.toggleFocusMode(false);
            }
            this.resetState();
            this.clearSavedSession();
            $('.btn-submit-quiz').html(`${this.icon('check-circle')} Selesai`);
            $('#btn-submit-sidebar').html(`${this.icon('check-circle')} Kumpulkan Jawaban`);
            $('#ai-soal-quiz-workspace').hide();
            $('#quiz-question-container').empty();
            $('#question-navigator-grid').empty();
            if ($('.ai-soal-edu-form').length) {
                $('.ai-soal-edu-form').show();
            } else {
                $('.history-card').show();
            }
            this.isSubmitting = false;
        }

        handleModalClick(e) {
            if (e.target.id === 'results-modal') {
                this.closeModal();
            }
        }

        handleKeydown(e) {
            if ($('#results-modal').length) {
                if (e.key === 'Escape') {
                    this.closeModal();
                }
                return;
            }

            if (!$('#ai-soal-quiz-workspace').is(':visible')) return;
            if (e.key === 'Escape' && this.isFocusMode) {
                this.toggleFocusMode(false);
                return;
            }

            const tag = (e.target.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                this.goToPreviousQuestion();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                this.goToNextQuestion();
            } else if (e.key === 'f' || e.key === 'F') {
                e.preventDefault();
                this.toggleFlagCurrentQuestion();
            } else if (/^[a-dA-D1-4]$/.test(e.key)) {
                const mapNum = { '1': 'A', '2': 'B', '3': 'C', '4': 'D' };
                const letter = mapNum[e.key] || e.key.toUpperCase();
                const $active = $('#quiz-question-container .question').eq(this.currentQuestionIndex);
                const $targetInput = $active.find(`input[value="${letter}"]`).first();
                if ($targetInput.length && !$targetInput.prop('disabled')) {
                    if ($targetInput.attr('type') === 'checkbox') {
                        $targetInput.prop('checked', !$targetInput.prop('checked')).trigger('change');
                    } else {
                        $targetInput.prop('checked', true).trigger('change');
                    }
                }
            }
        }
    }

    $(document).ready(function() {
        new AISoalEdu();
    });

})(jQuery);

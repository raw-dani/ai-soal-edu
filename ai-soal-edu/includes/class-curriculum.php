<?php
/**
 * Curriculum & Option Definitions for AI Soal Edu Plugin
 * Single source of truth for jenjang, kelas, mata pelajaran, tipe soal, difficulty, and quiz mode.
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_Soal_Edu_Curriculum {

    /**
     * Get available jenjang options.
     */
    public static function get_jenjang_options() {
        $options = array(
            'SD'  => __('Sekolah Dasar (SD)', 'ai-soal-edu'),
            'MI'  => __('Madrasah Ibtidaiyah (MI)', 'ai-soal-edu'),
            'SMP' => __('Sekolah Menengah Pertama (SMP)', 'ai-soal-edu'),
            'SMA' => __('Sekolah Menengah Atas (SMA)', 'ai-soal-edu'),
        );

        return apply_filters('ai_soal_edu_jenjang_options', $options);
    }

    /**
     * Get kelas options by jenjang.
     */
    public static function get_kelas_options($jenjang = '') {
        $options = array();

        switch ($jenjang) {
            case 'SD':
            case 'MI':
                for ($i = 1; $i <= 6; $i++) {
                    $options[$i] = sprintf(__('Kelas %d', 'ai-soal-edu'), $i);
                }
                break;

            case 'SMP':
                for ($i = 7; $i <= 9; $i++) {
                    $options[$i] = sprintf(__('Kelas %d', 'ai-soal-edu'), $i);
                }
                break;

            case 'SMA':
                for ($i = 10; $i <= 12; $i++) {
                    $options[$i] = sprintf(__('Kelas %d', 'ai-soal-edu'), $i);
                }
                break;

            default:
                $options = array();
                break;
        }

        return apply_filters('ai_soal_edu_kelas_options', $options, $jenjang);
    }

    /**
     * Get mata pelajaran options by jenjang and kelas (aligned with Kurikulum Merdeka).
     */
    public static function get_mapel_options($jenjang = '', $kelas = 0) {
        $kelas = intval($kelas);
        $options = array(
            'semua-mata-pelajaran' => __('Semua Mata Pelajaran (Campuran)', 'ai-soal-edu'),
        );

        switch ($jenjang) {
            case 'SD':
                if ($kelas >= 1 && $kelas <= 2) {
                    $options += array(
                        'bahasa-indonesia'     => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'       => __('Bahasa Inggris', 'ai-soal-edu'),
                        'matematika'           => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'pendidikan-agama'     => __('Pendidikan Agama & Budi Pekerti', 'ai-soal-edu'),
                        'pjok'                 => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                        'seni-budaya'          => __('Seni dan Budaya', 'ai-soal-edu'),
                        'seni-tari'            => __('Seni Tari', 'ai-soal-edu'),
                    );
                } elseif ($kelas >= 3 && $kelas <= 4) {
                    $options += array(
                        'bahasa-indonesia'     => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'       => __('Bahasa Inggris', 'ai-soal-edu'),
                        'ipas'                 => __('Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'ai-soal-edu'),
                        'matematika'           => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'pendidikan-agama'     => __('Pendidikan Agama & Budi Pekerti', 'ai-soal-edu'),
                        'pjok'                 => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                        'seni-rupa'            => __('Seni Rupa', 'ai-soal-edu'),
                        'seni-budaya'          => __('Seni dan Budaya', 'ai-soal-edu'),
                    );
                } elseif ($kelas >= 5 && $kelas <= 6) {
                    $options += array(
                        'bahasa-indonesia'                  => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'                    => __('Bahasa Inggris', 'ai-soal-edu'),
                        'ipas'                              => __('Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'ai-soal-edu'),
                        'matematika'                        => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila'              => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'pendidikan-agama'                  => __('Pendidikan Agama & Budi Pekerti', 'ai-soal-edu'),
                        'pjok'                              => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                        'seni-rupa'                         => __('Seni Rupa', 'ai-soal-edu'),
                        'seni-budaya'                       => __('Seni dan Budaya', 'ai-soal-edu'),
                        'koding-dan-kecerdasan-artifisial'  => __('Koding dan Kecerdasan Artifisial (KKA)', 'ai-soal-edu'),
                    );
                } else {
                    $options += array(
                        'bahasa-indonesia'     => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'       => __('Bahasa Inggris', 'ai-soal-edu'),
                        'ipas'                 => __('Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'ai-soal-edu'),
                        'matematika'           => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                    );
                }
                break;

            case 'MI':
                // Kurikulum Merdeka Madrasah Ibtidaiyah (KMA 450/2024 & KMA 1503/2025)
                if ($kelas >= 1 && $kelas <= 2) {
                    // Fase A (Kelas 1-2 MI): belum ada IPAS & SKI berdiri sendiri
                    $options += array(
                        'al-quran-hadis'       => __("Al-Qur'an Hadis", 'ai-soal-edu'),
                        'akidah-akhlak'        => __('Akidah Akhlak', 'ai-soal-edu'),
                        'fikih'                => __('Fikih', 'ai-soal-edu'),
                        'bahasa-arab'          => __('Bahasa Arab', 'ai-soal-edu'),
                        'bahasa-indonesia'     => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'matematika'           => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'pjok'                 => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                        'seni-budaya'          => __('Seni dan Budaya', 'ai-soal-edu'),
                        'bahasa-inggris'       => __('Bahasa Inggris', 'ai-soal-edu'),
                    );
                } elseif ($kelas >= 3 && $kelas <= 4) {
                    // Fase B (Kelas 3-4 MI): mulai ada SKI & IPAS
                    $options += array(
                        'al-quran-hadis'       => __("Al-Qur'an Hadis", 'ai-soal-edu'),
                        'akidah-akhlak'        => __('Akidah Akhlak', 'ai-soal-edu'),
                        'fikih'                => __('Fikih', 'ai-soal-edu'),
                        'ski'                  => __('Sejarah Kebudayaan Islam (SKI)', 'ai-soal-edu'),
                        'bahasa-arab'          => __('Bahasa Arab', 'ai-soal-edu'),
                        'bahasa-indonesia'     => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'       => __('Bahasa Inggris', 'ai-soal-edu'),
                        'ipas'                 => __('Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'ai-soal-edu'),
                        'matematika'           => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'pjok'                 => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                        'seni-budaya'          => __('Seni dan Budaya', 'ai-soal-edu'),
                    );
                } elseif ($kelas >= 5 && $kelas <= 6) {
                    // Fase C (Kelas 5-6 MI): lengkap termasuk Koding & Kecerdasan Artifisial (KMA 1503/2025)
                    $options += array(
                        'al-quran-hadis'                   => __("Al-Qur'an Hadis", 'ai-soal-edu'),
                        'akidah-akhlak'                    => __('Akidah Akhlak', 'ai-soal-edu'),
                        'fikih'                            => __('Fikih', 'ai-soal-edu'),
                        'ski'                              => __('Sejarah Kebudayaan Islam (SKI)', 'ai-soal-edu'),
                        'bahasa-arab'                      => __('Bahasa Arab', 'ai-soal-edu'),
                        'bahasa-indonesia'                 => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'                   => __('Bahasa Inggris', 'ai-soal-edu'),
                        'ipas'                             => __('Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'ai-soal-edu'),
                        'matematika'                       => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila'             => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'pjok'                             => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                        'seni-budaya'                      => __('Seni dan Budaya', 'ai-soal-edu'),
                        'koding-dan-kecerdasan-artifisial' => __('Koding dan Kecerdasan Artifisial (KKA)', 'ai-soal-edu'),
                    );
                } else {
                    // Default MI ketika kelas belum dipilih
                    $options += array(
                        'al-quran-hadis'       => __("Al-Qur'an Hadis", 'ai-soal-edu'),
                        'akidah-akhlak'        => __('Akidah Akhlak', 'ai-soal-edu'),
                        'fikih'                => __('Fikih', 'ai-soal-edu'),
                        'ski'                  => __('Sejarah Kebudayaan Islam (SKI)', 'ai-soal-edu'),
                        'bahasa-arab'          => __('Bahasa Arab', 'ai-soal-edu'),
                        'bahasa-indonesia'     => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'       => __('Bahasa Inggris', 'ai-soal-edu'),
                        'ipas'                 => __('Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'ai-soal-edu'),
                        'matematika'           => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila' => __('Pendidikan Pancasila', 'ai-soal-edu'),
                    );
                }
                break;

            case 'SMP':
                $options += array(
                    'bahasa-indonesia'                  => __('Bahasa Indonesia', 'ai-soal-edu'),
                    'bahasa-inggris'                    => __('Bahasa Inggris', 'ai-soal-edu'),
                    'ipa'                               => __('Ilmu Pengetahuan Alam (IPA)', 'ai-soal-edu'),
                    'ips'                               => __('Ilmu Pengetahuan Sosial (IPS)', 'ai-soal-edu'),
                    'informatika'                       => __('Informatika', 'ai-soal-edu'),
                    'koding-dan-kecerdasan-artifisial'  => __('Koding dan Kecerdasan Artifisial (KKA)', 'ai-soal-edu'),
                    'matematika'                        => __('Matematika', 'ai-soal-edu'),
                    'pendidikan-pancasila'              => __('Pendidikan Pancasila', 'ai-soal-edu'),
                    'pendidikan-agama'                  => __('Pendidikan Agama & Budi Pekerti', 'ai-soal-edu'),
                    'pjok'                              => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                    'prakarya'                          => __('Prakarya', 'ai-soal-edu'),
                    'seni-rupa'                         => __('Seni Rupa', 'ai-soal-edu'),
                );
                break;

            case 'SMA':
                if ($kelas === 10) {
                    $options += array(
                        'bahasa-indonesia'                  => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'                    => __('Bahasa Inggris', 'ai-soal-edu'),
                        'biologi'                           => __('Biologi', 'ai-soal-edu'),
                        'ekonomi'                           => __('Ekonomi', 'ai-soal-edu'),
                        'fisika'                            => __('Fisika', 'ai-soal-edu'),
                        'geografi'                          => __('Geografi', 'ai-soal-edu'),
                        'kimia'                             => __('Kimia', 'ai-soal-edu'),
                        'ipa'                               => __('Ilmu Pengetahuan Alam (IPA)', 'ai-soal-edu'),
                        'ips'                               => __('Ilmu Pengetahuan Sosial (IPS)', 'ai-soal-edu'),
                        'informatika'                       => __('Informatika', 'ai-soal-edu'),
                        'koding-dan-kecerdasan-artifisial'  => __('Koding dan Kecerdasan Artifisial (KKA)', 'ai-soal-edu'),
                        'matematika'                        => __('Matematika', 'ai-soal-edu'),
                        'pendidikan-pancasila'              => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'pendidikan-agama'                  => __('Pendidikan Agama & Budi Pekerti', 'ai-soal-edu'),
                        'pjok'                              => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                        'prakarya'                          => __('Prakarya', 'ai-soal-edu'),
                        'sejarah'                           => __('Sejarah', 'ai-soal-edu'),
                        'seni-musik'                        => __('Seni Musik', 'ai-soal-edu'),
                        'seni-rupa'                         => __('Seni Rupa', 'ai-soal-edu'),
                        'seni-tari'                         => __('Seni Tari', 'ai-soal-edu'),
                        'sosiologi'                         => __('Sosiologi', 'ai-soal-edu'),
                    );
                } elseif ($kelas >= 11 && $kelas <= 12) {
                    $options += array(
                        'antropologi'                   => __('Antropologi', 'ai-soal-edu'),
                        'bahasa-asing'                  => __('Bahasa Asing', 'ai-soal-edu'),
                        'bahasa-indonesia'              => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'                => __('Bahasa Inggris', 'ai-soal-edu'),
                        'bahasa-inggris-tingkat-lanjut' => __('Bahasa Inggris Tingkat Lanjut', 'ai-soal-edu'),
                        'biologi'                       => __('Biologi', 'ai-soal-edu'),
                        'ekonomi'                       => __('Ekonomi', 'ai-soal-edu'),
                        'fisika'                        => __('Fisika', 'ai-soal-edu'),
                        'geografi'                      => __('Geografi', 'ai-soal-edu'),
                        'informatika'                   => __('Informatika', 'ai-soal-edu'),
                        'koding-dan-kecerdasan-artifisial' => __('Koding dan Kecerdasan Artifisial (KKA)', 'ai-soal-edu'),
                        'kimia'                         => __('Kimia', 'ai-soal-edu'),
                        'matematika'                    => __('Matematika', 'ai-soal-edu'),
                        'matematika-tingkat-lanjut'     => __('Matematika Tingkat Lanjut', 'ai-soal-edu'),
                        'pendidikan-pancasila'          => __('Pendidikan Pancasila', 'ai-soal-edu'),
                        'pendidikan-agama'              => __('Pendidikan Agama & Budi Pekerti', 'ai-soal-edu'),
                        'pjok'                          => __('Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'ai-soal-edu'),
                        'prakarya'                      => __('Prakarya & Kewirausahaan', 'ai-soal-edu'),
                        'sejarah'                       => __('Sejarah', 'ai-soal-edu'),
                        'seni-musik'                    => __('Seni Musik', 'ai-soal-edu'),
                        'seni-rupa'                     => __('Seni Rupa', 'ai-soal-edu'),
                        'seni-tari'                     => __('Seni Tari', 'ai-soal-edu'),
                        'sosiologi'                     => __('Sosiologi', 'ai-soal-edu'),
                    );
                } else {
                    $options += array(
                        'bahasa-indonesia' => __('Bahasa Indonesia', 'ai-soal-edu'),
                        'bahasa-inggris'   => __('Bahasa Inggris', 'ai-soal-edu'),
                        'matematika'       => __('Matematika', 'ai-soal-edu'),
                        'ipa'              => __('Ilmu Pengetahuan Alam (IPA)', 'ai-soal-edu'),
                        'ips'              => __('Ilmu Pengetahuan Sosial (IPS)', 'ai-soal-edu'),
                    );
                }
                break;

            default:
                break;
        }

        return apply_filters('ai_soal_edu_mapel_options', $options, $jenjang, $kelas);
    }

    /**
     * Get available question types based on jenjang and kelas.
     */
    public static function get_tipe_soal_options($jenjang = '', $kelas = 0) {
        $kelas = intval($kelas);
        $options = array(
            'semua-tipe-soal' => __('Semua Tipe Soal (Campuran)', 'ai-soal-edu'),
            'pilihan-ganda'   => __('Pilihan Ganda (A/B/C/D)', 'ai-soal-edu'),
            'benar-salah'     => __('Benar / Salah (True/False)', 'ai-soal-edu'),
        );

        switch ($jenjang) {
            case 'SD':
            case 'MI':
                if ($kelas >= 4) {
                    $options['menjodohkan'] = __('Menjodohkan (Matching)', 'ai-soal-edu');
                }
                if ($kelas >= 5) {
                    $options['pilihan-ganda-kompleks'] = __('Pilihan Ganda Kompleks (Multi-Jawaban)', 'ai-soal-edu');
                }
                break;

            case 'SMP':
            case 'SMA':
                $options['menjodohkan'] = __('Menjodohkan (Matching)', 'ai-soal-edu');
                $options['pilihan-ganda-kompleks'] = __('Pilihan Ganda Kompleks (Multi-Jawaban)', 'ai-soal-edu');
                break;

            default:
                break;
        }

        return apply_filters('ai_soal_edu_tipe_soal_options', $options, $jenjang, $kelas);
    }

    /**
     * Get allowed concrete question types for mixed ("semua-tipe-soal") generation.
     */
    public static function get_allowed_concrete_types($jenjang = '', $kelas = 0) {
        $all = self::get_tipe_soal_options($jenjang, $kelas);
        unset($all['semua-tipe-soal']);
        return array_keys($all);
    }

    /**
     * Get human-readable label for a question type.
     */
    public static function get_tipe_soal_label($tipe_soal) {
        $labels = array(
            'pilihan-ganda'          => __('Pilihan Ganda (A/B/C/D)', 'ai-soal-edu'),
            'benar-salah'            => __('Benar / Salah', 'ai-soal-edu'),
            'menjodohkan'            => __('Menjodohkan', 'ai-soal-edu'),
            'pilihan-ganda-kompleks' => __('Pilihan Ganda Kompleks (Multi-Jawaban)', 'ai-soal-edu'),
            'semua-tipe-soal'        => __('Campuran Berbagai Tipe Soal', 'ai-soal-edu'),
        );

        return isset($labels[$tipe_soal]) ? $labels[$tipe_soal] : $labels['pilihan-ganda'];
    }

    /**
     * Get human-readable label for a mata pelajaran slug.
     */
    public static function get_mapel_label($slug, $jenjang = '', $kelas = 0) {
        $options = self::get_mapel_options($jenjang, $kelas);
        if (isset($options[$slug])) {
            return trim($options[$slug]);
        }

        return ucwords(str_replace('-', ' ', $slug));
    }

    /**
     * Get difficulty / cognitive level options (Bloom's Taxonomy).
     */
    public static function get_difficulty_options() {
        $options = array(
            'sedang'   => __('Sedang — Aplikasi & Pemahaman (C3–C4)', 'ai-soal-edu'),
            'mudah'    => __('Mudah — Pemahaman Dasar (C1–C2)', 'ai-soal-edu'),
            'sulit'    => __('Sulit / HOTS — Penalaran & Analisis (C5–C6)', 'ai-soal-edu'),
            'campuran' => __('Campuran — Mudah, Sedang, dan HOTS', 'ai-soal-edu'),
        );

        return apply_filters('ai_soal_edu_difficulty_options', $options);
    }

    /**
     * Get quiz mode options.
     */
    public static function get_quiz_mode_options() {
        return array(
            'ujian'   => __('Mode Ujian (Timer berjalan, pembahasan setelah selesai)', 'ai-soal-edu'),
            'latihan' => __('Mode Latihan (Tanpa tekanan waktu, cek pembahasan per soal)', 'ai-soal-edu'),
        );
    }

    /**
     * Get jumlah soal options up to configured maximum.
     */
    public static function get_jumlah_soal_options($max_member = 20) {
        $max_member = max(5, intval($max_member));
        $presets = array(5, 10, 15, 20, 25, 30);
        $options = array();

        foreach ($presets as $num) {
            if ($num <= $max_member) {
                $options[$num] = sprintf(__('%d Soal', 'ai-soal-edu'), $num);
            }
        }

        if (empty($options)) {
            $options[5] = sprintf(__('%d Soal', 'ai-soal-edu'), 5);
        }

        return $options;
    }

    /**
     * Build complete curriculum structure for frontend localization (single source of truth).
     */
    public static function get_curriculum_for_js() {
        $data = array(
            'jenjang'    => self::get_jenjang_options(),
            'kelas'      => array(),
            'mapel'      => array(),
            'tipe_soal'  => array(),
            'difficulty' => self::get_difficulty_options(),
            'modes'      => self::get_quiz_mode_options(),
        );

        foreach (array_keys($data['jenjang']) as $jenjang) {
            $kelas_list = self::get_kelas_options($jenjang);
            $data['kelas'][$jenjang] = $kelas_list;
            $data['mapel'][$jenjang] = array('0' => self::get_mapel_options($jenjang, 0));
            $data['tipe_soal'][$jenjang] = array('0' => self::get_tipe_soal_options($jenjang, 0));

            foreach (array_keys($kelas_list) as $kelas_num) {
                $data['mapel'][$jenjang][(string) $kelas_num] = self::get_mapel_options($jenjang, $kelas_num);
                $data['tipe_soal'][$jenjang][(string) $kelas_num] = self::get_tipe_soal_options($jenjang, $kelas_num);
            }
        }

        return $data;
    }

    /**
     * Validate user-submitted quiz parameters against curriculum options.
     */
    public static function validate_params($jenjang, $kelas, $mata_pelajaran, $tipe_soal, $difficulty = 'sedang', $mode = 'ujian') {
        $jenjang_options = self::get_jenjang_options();
        if (!isset($jenjang_options[$jenjang])) {
            return new WP_Error('invalid_jenjang', __('Jenjang pendidikan tidak valid.', 'ai-soal-edu'));
        }

        $kelas = intval($kelas);
        $kelas_options = self::get_kelas_options($jenjang);
        if (!isset($kelas_options[$kelas])) {
            return new WP_Error('invalid_kelas', __('Kelas tidak sesuai dengan jenjang yang dipilih.', 'ai-soal-edu'));
        }

        $mapel_options = self::get_mapel_options($jenjang, $kelas);
        if (!isset($mapel_options[$mata_pelajaran])) {
            return new WP_Error('invalid_mapel', __('Mata pelajaran tidak valid untuk jenjang dan kelas ini.', 'ai-soal-edu'));
        }

        $tipe_options = self::get_tipe_soal_options($jenjang, $kelas);
        if (!isset($tipe_options[$tipe_soal])) {
            return new WP_Error('invalid_tipe_soal', __('Tipe soal tidak valid untuk jenjang dan kelas ini.', 'ai-soal-edu'));
        }

        $difficulty_options = self::get_difficulty_options();
        if (!isset($difficulty_options[$difficulty])) {
            return new WP_Error('invalid_difficulty', __('Tingkat kesulitan tidak valid.', 'ai-soal-edu'));
        }

        $mode_options = self::get_quiz_mode_options();
        if (!isset($mode_options[$mode])) {
            return new WP_Error('invalid_mode', __('Mode kuis tidak valid.', 'ai-soal-edu'));
        }

        return true;
    }
}

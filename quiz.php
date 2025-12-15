<?php

/*

Plugin Name: Quiz Plugin
Description: Quiz Plugin that manages create quiz subject and class wise.
Author: Sk  

*/



class QUIZ
{

    public function __construct()
    {
        register_activation_hook(__FILE__, array('QUIZ', 'createTable'));
        // register_deactivation_hook(__FILE__, array('QUIZ', 'dropTable'));
        add_action('wp_enqueue_scripts', array($this, 'addScripts'));
        add_shortcode('quiz_form', array($this, 'quizFormShortcode'));
        add_shortcode('list_quiz', array($this, 'listQuizShortcode'));
        add_action('wp_ajax_addQuiz', array($this, 'addQuiz'));
        add_action('wp_ajax_nopriv_addQuiz', array($this, 'addQuiz'));
        add_action('wp_ajax_updateQuiz', array($this, 'updateQuiz'));
        add_action('wp_ajax_nopriv_updateQuiz', array($this, 'updateQuiz'));
    }


    function addScripts()
    {
        wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', array(), '5.3.3', 'all');
        wp_enqueue_style("quiz-style", plugin_dir_url(__FILE__)  . '/assets/css/style.css', array(), "1.0", "all");


        wp_enqueue_script(
            'quiz-js',
            plugin_dir_url(__FILE__)  . '/assets/js/script.js',
            array('jquery'),
            '1.0',
            true
        );
        wp_localize_script('quiz-js', 'my_ajax_object', array(
            'ajax_url' => admin_url('admin-ajax.php'),
        ));

        wp_enqueue_script(
            'jquery-validate',
            'https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js',
            array('jquery',),
            '1.19.5',
            true
        );
        wp_enqueue_script('sweetalert', 'https://cdn.jsdelivr.net/npm/sweetalert2@11', [], null, true);
    }


    public function quizFormShortcode()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'quiz_table';
        $quiz_data = null;
        $quiz_id = 0;

        if (isset($_GET['id'])) {
            $quiz_id = intval($_GET['id']);
            $quiz_row = $wpdb->get_row("SELECT * FROM $table_name WHERE id = $quiz_id");

            if ($quiz_row) {
                $questions_json   = json_decode($quiz_row->question, true) ?? [];
                $option_a_json    = json_decode($quiz_row->option_a, true) ?? [];
                $option_b_json    = json_decode($quiz_row->option_b, true) ?? [];
                $option_c_json    = json_decode($quiz_row->option_c, true) ?? [];
                $option_d_json    = json_decode($quiz_row->option_d, true) ?? [];
                $correct_ans_json = json_decode($quiz_row->correct_ans, true) ?? [];

                $quiz_data = [
                    'class_option'   => $quiz_row->class_option,
                    'subject_option' => $quiz_row->subject_option,
                    'questions'      => []
                ];

                for ($i = 0; $i < count($questions_json); $i++) {
                    $quiz_data['questions'][] = [
                        'question'    => $questions_json[$i][0] ?? '',
                        'option_a'    => $option_a_json[$i][0] ?? '',
                        'option_b'    => $option_b_json[$i][0] ?? '',
                        'option_c'    => $option_c_json[$i][0] ?? '',
                        'option_d'    => $option_d_json[$i][0] ?? '',
                        'correct_ans' => $correct_ans_json[$i][0] ?? ''
                    ];
                }
            }
        }

        $questions = $quiz_data['questions'] ?? [
            ['question' => '', 'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '', 'correct_ans' => '']
        ];

        ob_start();
?>
        <style>
            .error {
                color: red;
            }
        </style>
        <div class="container-fluid d-flex justify-content-center align-items-center">
            <div class="card vw-100 shadow-lg p-4">
                <h3 class="text-center mb-4"><?php echo $quiz_data ? 'Update Quiz' : 'Add Quiz'; ?></h3>
                <form action="" method="post" id="add-quiz-form">
                    <input type="hidden" name="quiz_id" value="<?php echo esc_attr($quiz_id); ?>">

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="classDropdown" class="form-label">Choose Class</label>
                            <select id="classDropdown" name="class_option" class="form-select" data-rule-required="true">
                                <option value="">--Please choose--</option>
                                <?php
                                $classes = ['BCA', 'MCA', 'B.tech', 'Diploma'];
                                foreach ($classes as $class) {
                                    $selected = ($quiz_data && $quiz_data['class_option'] === $class) ? 'selected' : '';
                                    echo "<option value='{$class}' {$selected}>{$class}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="subjectDropdown" class="form-label">Choose Subject</label>
                            <select id="subjectDropdown" name="subject_option" class="form-select" data-rule-required="true">
                                <option value="">--Please choose--</option>
                                <?php
                                $subjects = ['Computer', 'Javascript', 'PHP', 'C++'];
                                foreach ($subjects as $subject) {
                                    $selected = ($quiz_data && $quiz_data['subject_option'] === $subject) ? 'selected' : '';
                                    echo "<option value='{$subject}' {$selected}>{$subject}</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div id="quiz-container">
                        <?php foreach ($questions as $index => $q): ?>
                            <div class="quiz mb-3" style="background-color:#efeded; padding:19px; border-radius:10px;">
                                <span class="close-icon" style="color:red; float:right; cursor:pointer;">X</span>
                                <div class="mb-3">
                                    <label class="form-label">Question</label>
                                    <input type="text" name="question[]" class="form-control" placeholder="Enter question" value="<?php echo esc_attr($q['question']); ?>" data-rule-required="true">
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label>Option A</label>
                                        <input type="text" name="option_a[]" class="form-control choice-input" value="<?php echo esc_attr($q['option_a']); ?>" data-rule-required="true">
                                    </div>
                                    <div class="col-md-6">
                                        <label>Option B</label>
                                        <input type="text" name="option_b[]" class="form-control choice-input" value="<?php echo esc_attr($q['option_b']); ?>" data-rule-required="true">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label>Option C</label>
                                        <input type="text" name="option_c[]" class="form-control choice-input" value="<?php echo esc_attr($q['option_c']); ?>" data-rule-required="true">
                                    </div>
                                    <div class="col-md-6">
                                        <label>Option D</label>
                                        <input type="text" name="option_d[]" class="form-control choice-input" value="<?php echo esc_attr($q['option_d']); ?>" data-rule-required="true">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Correct Answer</label>
                                    <select name="correct_ans[]" class="form-select answer" id="answer" data-rule-required="true">
                                        <option value="">--Please choose--</option>
                                        <?php
                                        $options_map = [
                                            'A' => $q['option_a'],
                                            'B' => $q['option_b'],
                                            'C' => $q['option_c'],
                                            'D' => $q['option_d'],
                                        ];
                                        foreach ($options_map as $label => $val) {
                                            if ($val !== '') {
                                                $selected = ($q['correct_ans'] === $val) ? 'selected' : '';
                                                echo "<option value='" . esc_attr($val) . "' $selected>Option {$label}</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" id="clone_btn" class="btn btn-primary mb-3">Add more</button>
                    <button type="submit" name="submit_quiz" class="btn btn-primary w-100"><?php echo $quiz_data ? 'Update' : 'Submit'; ?></button>
                </form>
            </div>
        </div>
    <?php


        return ob_get_clean();
    }







    public static function createTable()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . "quiz_table";
        $charset_collate = $wpdb->get_charset_collate();

        $tableSql = "CREATE TABLE $table_name (
            id int(5) NOT NULL AUTO_INCREMENT,
            class_option varchar(120) NOT NULL,
            subject_option varchar(120) NOT NULL,
            question varchar(120) NOT NULL,
            option_a varchar(120) NOT NULL,
            option_b varchar(120) NOT NULL,
            option_c varchar(120) NOT NULL,
            option_d varchar(120) NOT NULL,
            correct_ans varchar(120) NOT NULL,
            created_at timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($tableSql);
    }

    public  static function dropTable()
    {
        global $wpdb;
        $tablePrefix = $wpdb->prefix;
        $dropTableMySQL = "DROP TABLE IF EXISTS {$tablePrefix}quiz_table";
        $wpdb->query($dropTableMySQL);
    }


    public function addQuiz()
    {
        global $wpdb;

        $class_option    = sanitize_text_field($_POST['class_option']);
        $subject_option = sanitize_text_field($_POST['subject_option']);

        $question = array_map('sanitize_text_field', $_POST['question']);
        $option_a = array_map('sanitize_text_field', $_POST['option_a']);
        $option_b = array_map('sanitize_text_field', $_POST['option_b']);
        $option_c = array_map('sanitize_text_field', $_POST['option_c']);
        $option_d = array_map('sanitize_text_field', $_POST['option_d']);
        $correct_ans   = array_map('sanitize_text_field', $_POST['correct_ans']);

        $question_json   = wp_json_encode(array_map(fn($q) => [$q], $question));
        $option_a_json   = wp_json_encode(array_map(fn($o) => [$o], $option_a));
        $option_b_json   = wp_json_encode(array_map(fn($o) => [$o], $option_b));
        $option_c_json   = wp_json_encode(array_map(fn($o) => [$o], $option_c));
        $option_d_json   = wp_json_encode(array_map(fn($o) => [$o], $option_d));
        $correct_ans_json = wp_json_encode(array_map(fn($c) => [$c], $correct_ans));


        $questions = $_POST['question'];
        $inserted = $wpdb->insert(
            $wpdb->prefix . 'quiz_table',
            [
                'class_option'   => $class_option,
                'subject_option' => $subject_option,
                'question'       => $question_json,
                'option_a'       => $option_a_json,
                'option_b'       => $option_b_json,
                'option_c'       => $option_c_json,
                'option_d'       => $option_d_json,
                'correct_ans'    => $correct_ans_json
            ],
        );
        if ($inserted) {
            wp_send_json_success('Form submitted successfully!');
        } else {
            wp_send_json_error('Form not submitted!');
        }

        wp_die();
    }


    public function listQuizShortcode()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'quiz_table';
        $quizzes = $wpdb->get_results("SELECT * FROM $table_name ORDER BY id");

    ?>
        <div class="container mt-4">
            <h3 class="text-center mb-4">Quiz Questions</h3>

            <?php foreach ($quizzes as $quizIndex => $quiz): ?>
                <?php
                $questions   = json_decode($quiz->question, true);
                $option_a   = json_decode($quiz->option_a, true);
                $option_b   = json_decode($quiz->option_b, true);
                $option_c   = json_decode($quiz->option_c, true);
                $option_d   = json_decode($quiz->option_d, true);
                $correct_ans = json_decode($quiz->correct_ans, true);
                ?>

                <div class="card mb-4 shadow-lg">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <span>Quiz <?= $quizIndex + 1 ?> (<?= esc_html($quiz->class_option) ?> - <?= esc_html($quiz->subject_option) ?>)</span>
                        <div>
                            <a href="<?php
                                        echo add_query_arg(
                                            'id',
                                            $quiz->id,
                                            get_permalink(109)
                                        );
                                        ?>" class="btn btn-warning">Edit</a>

                            <a href="?action=delete&id=<?= $quiz->id ?>"
                                class="btn btn-danger"
                                onclick="return confirm('Are you sure you want to delete this quiz?');">
                                Delete
                            </a>

                        </div>
                    </div>
                    <div class="card-body">
                        <?php foreach ($questions as $i => $q): ?>
                            <div class="mb-4">
                                <h5>Q<?= $i + 1 ?>. <?= $q[0] ?></h5>
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item <?= ($correct_ans[$i][0] == 'A') ? 'list-group-item-success' : '' ?>">
                                        <strong>A:</strong> <?= $option_a[$i][0] ?>
                                    </li>
                                    <li class="list-group-item <?= ($correct_ans[$i][0] == 'B') ? 'list-group-item-success' : '' ?>">
                                        <strong>B:</strong> <?= $option_b[$i][0] ?>
                                    </li>
                                    <li class="list-group-item <?= ($correct_ans[$i][0] == 'C') ? 'list-group-item-success' : '' ?>">
                                        <strong>C:</strong> <?= $option_c[$i][0] ?>
                                    </li>
                                    <li class="list-group-item <?= ($correct_ans[$i][0] == 'D') ? 'list-group-item-success' : '' ?>">
                                        <strong>D:</strong> <?= $option_d[$i][0] ?>
                                    </li>
                                </ul>
                                <p class="mt-2"><strong>Correct Answer:</strong> <?= $correct_ans[$i][0] ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
<?php
    }


    public function updateQuiz()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'quiz_table';

        $id = intval($_POST['id']);

        if (!$id) {
            wp_send_json_error(['message' => 'Invalid Quiz ID']);
        }

        $class_option   = sanitize_text_field($_POST['class_option']);
        $subject_option = sanitize_text_field($_POST['subject_option']);

        $question    = array_map('sanitize_text_field', $_POST['question']);
        $option_a    = array_map('sanitize_text_field', $_POST['option_a']);
        $option_b    = array_map('sanitize_text_field', $_POST['option_b']);
        $option_c    = array_map('sanitize_text_field', $_POST['option_c']);
        $option_d    = array_map('sanitize_text_field', $_POST['option_d']);
        $correct_ans = array_map('sanitize_text_field', $_POST['correct_ans']);

        $question_json    = wp_json_encode(array_map(fn($q) => [$q], $question));
        $option_a_json    = wp_json_encode(array_map(fn($o) => [$o], $option_a));
        $option_b_json    = wp_json_encode(array_map(fn($o) => [$o], $option_b));
        $option_c_json    = wp_json_encode(array_map(fn($o) => [$o], $option_c));
        $option_d_json    = wp_json_encode(array_map(fn($o) => [$o], $option_d));
        $correct_ans_json = wp_json_encode(array_map(fn($c) => [$c], $correct_ans));

        $updated = $wpdb->update(
            $table_name,
            [
                'class_option'   => $class_option,
                'subject_option' => $subject_option,
                'question'       => $question_json,
                'option_a'       => $option_a_json,
                'option_b'       => $option_b_json,
                'option_c'       => $option_c_json,
                'option_d'       => $option_d_json,
                'correct_ans'    => $correct_ans_json,
            ],
            ['id' => $id]
        );

        if ($updated !== false) {
            wp_send_json_success(['message' => 'Quiz updated successfully!']);
        } else {
            wp_send_json_error(['message' => 'Quiz update failed!']);
        }

        wp_die();
    }
}
new QUIZ();

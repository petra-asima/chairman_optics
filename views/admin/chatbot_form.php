<?php
// Add or edit an answer for the "Ask us" assistant.
//   chatbot_form.php              -> a new answer
//   chatbot_form.php?id=N         -> edit answer N
//   chatbot_form.php?question=N   -> answer unanswered question N (its text is filled in)
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ChatbotController.php';
require_staff(['Receptionist', 'Optometrist']);

$controller = new ChatbotController();
$answer     = isset($_GET['id']) ? $controller->getAnswer((int) $_GET['id']) : false;
$question   = isset($_GET['question']) ? $controller->getQuestion((int) $_GET['question']) : false;
$isEdit     = $answer !== false;
if ((isset($_GET['id']) && !$isEdit) || (isset($_GET['question']) && !$question)) {
    set_flash('error', 'That answer or question no longer exists.');
    redirect('views/admin/chatbot.php');
}

$errors = get_form_errors();
// After a failed save the typed values come back; a question from a customer starts the form
$values = $_SESSION['old'] ?? ($answer ?: ($question ? ['faq_question' => $question['question_text'], 'is_active' => '1'] : ['is_active' => '1']));
$val    = fn(string $key): string => e($values[$key] ?? '');

$pageTitle = $isEdit ? 'Edit Answer' : 'Add an Answer';
require __DIR__ . '/../layout/admin_header.php';
?>

<p><a href="<?= url('views/admin/chatbot.php' . ($question ? '?tab=Open' : '')) ?>" class="admin-link-small">&larr; Back to chatbot answers</a></p>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<?php if ($question): ?>
    <div class="alert alert-info">
        A customer asked: <strong><?= e($question['question_text']) ?></strong>
        (<?= (int) $question['times_asked'] ?> time<?= (int) $question['times_asked'] === 1 ? '' : 's' ?>).
        Tidy the question up if you like, then write the answer.
    </div>
<?php endif; ?>

<form action="<?= url('actions/save_chatbot_answer_action.php') ?>" method="POST" novalidate class="admin-form">
    <?= csrf_field() ?>
    <input type="hidden" name="faq_id" value="<?= $isEdit ? (int) $answer['faq_id'] : 0 ?>">
    <input type="hidden" name="question_id" value="<?= $question ? (int) $question['question_id'] : 0 ?>">

    <fieldset class="admin-panel">
        <legend>The question</legend>

        <div class="form-group">
            <label for="faq_question">Question <span class="required">*</span></label>
            <input type="text" id="faq_question" name="faq_question" value="<?= $val('faq_question') ?>" maxlength="200" required>
            <p class="field-hint">Write it the way a customer would ask, e.g. "Do you accept NHIS?". It is also shown as a suggestion button.</p>
            <?= field_error($errors, 'faq_question') ?>
        </div>

        <div class="form-group">
            <label for="faq_keywords">Other words people use</label>
            <input type="text" id="faq_keywords" name="faq_keywords" value="<?= $val('faq_keywords') ?>" maxlength="500">
            <p class="field-hint">Separate with commas, e.g. "insurance, nhis, health insurance, company pays". The assistant already copes with typos and word endings.</p>
            <?= field_error($errors, 'faq_keywords') ?>
        </div>

        <div class="form-group">
            <label for="faq_category">Category <span class="required">*</span></label>
            <select id="faq_category" name="faq_category" required>
                <option value="">Choose...</option>
                <?php foreach (ChatbotController::CATEGORIES as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= ($values['faq_category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'faq_category') ?>
        </div>
    </fieldset>

    <fieldset class="admin-panel">
        <legend>The answer</legend>

        <div class="form-group">
            <label for="faq_answer">Answer <span class="required">*</span></label>
            <textarea id="faq_answer" name="faq_answer" rows="6" maxlength="1500" required><?= $val('faq_answer') ?></textarea>
            <p class="field-hint">
                Plain text, short and friendly. These are filled in with the live details from Business Settings:
                <?= e(implode(' ', ChatbotController::ANSWER_TOKENS)) ?>.
                Eye-health answers should give general information only and suggest an eye exam: never a diagnosis.
            </p>
            <?= field_error($errors, 'faq_answer') ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="link_label">Button text (optional)</label>
                <input type="text" id="link_label" name="link_label" value="<?= $val('link_label') ?>" maxlength="60" placeholder="e.g. Book an eye exam">
                <?= field_error($errors, 'link_label') ?>
            </div>
            <div class="form-group">
                <label for="link_url">Button link (optional)</label>
                <input type="text" id="link_url" name="link_url" value="<?= $val('link_url') ?>" maxlength="255" placeholder="e.g. views/book_appointment.php">
                <p class="field-hint">A page of this site, such as views/services.php, or a full address starting with https://</p>
                <?= field_error($errors, 'link_url') ?>
            </div>
        </div>

        <div class="form-group">
            <label class="check-label">
                <input type="checkbox" name="is_active" value="1" <?= (string) ($values['is_active'] ?? '0') === '1' ? 'checked' : '' ?>>
                Switched on: the assistant may use this answer
            </label>
            <p class="field-hint">An answer that still has text in [square brackets] cannot be switched on.</p>
        </div>

        <button type="submit" class="btn btn-primary">Save Answer</button>
    </fieldset>
</form>

<?php
clear_old();
require __DIR__ . '/../layout/admin_footer.php';
?>

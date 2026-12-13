<?php
// Chatbot Answers: what the "Ask us" assistant knows, and what it could not answer.
//   chatbot.php                   -> the answers staff wrote
//   chatbot.php?tab=Open          -> questions it could not answer (newest gaps to fill)
//   chatbot.php?tab=Ignored       -> questions staff chose to ignore
//   chatbot.php?try=...           -> "Try a question": what it would answer, and why
// Front desk staff and optometrists look after it (eye-health answers
// should be checked by the optometrist).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ChatbotController.php';
require_staff(['Receptionist', 'Optometrist']);

$controller = new ChatbotController();
$tab        = (string) ($_GET['tab'] ?? 'Answers');
$tabs       = ['Answers' => 'Answers', 'Open' => 'Unanswered questions', 'Ignored' => 'Ignored'];
if (!isset($tabs[$tab])) {
    $tab = 'Answers';
}

// The tables only exist after database/update_chatbot.sql is run
try {
    $questionPage = $controller->getQuestionPage($tab === 'Answers' ? 'Open' : $tab);
    $answers      = $tab === 'Answers' ? $controller->getAnswers() : [];
} catch (mysqli_sql_exception $ex) {
    log_error('Chatbot Answers page: ' . $ex->getMessage());
    set_flash('error', 'The chatbot tables are missing. Run database/update_chatbot.sql in phpMyAdmin first.');
    redirect('views/admin/dashboard.php');
}

// "Try a question" box
$try    = mb_substr(trim((string) ($_GET['try'] ?? '')), 0, 300);
$tryOut = $try !== '' ? $controller->tryQuestion($try) : null;

$pageTitle = 'Chatbot Answers';
require __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-toolbar">
    <p class="admin-intro">
        The "Ask us" assistant answers from the business details in Business Settings, the shop, and the answers below.
        When it cannot answer, the question appears under <strong>Unanswered questions</strong> so you can write an answer.
    </p>
    <a href="<?= url('views/admin/chatbot_form.php') ?>" class="btn btn-primary btn-small">
        <span class="material-symbols-outlined" aria-hidden="true">add_comment</span> Add an Answer
    </a>
</div>

<!-- Try a question: staff see what customers would get, and why -->
<section class="admin-panel chatbot-try" aria-labelledby="try-title">
    <h2 id="try-title">Try a question</h2>
    <form method="GET" action="<?= url('views/admin/chatbot.php') ?>" class="chatbot-try-form">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <label for="try" class="visually-hidden">Question to try</label>
        <input type="text" id="try" name="try" value="<?= e($try) ?>" maxlength="300" placeholder="e.g. do you accept insurance?">
        <button type="submit" class="btn btn-outline btn-small">Ask</button>
    </form>
    <?php if ($tryOut !== null): ?>
        <div class="chatbot-try-result" role="status">
            <?php foreach ($tryOut['reply']['replies'] as $r): ?>
                <p class="chatbot-try-answer"><?= nl2br(e($r['text'])) ?></p>
                <?php if (!empty($r['links'])): ?>
                    <p class="muted">Buttons: <?= e(implode(' | ', array_column($r['links'], 'label'))) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!empty($tryOut['reply']['options'])): ?>
                <p class="muted">Suggestions: <?= e(implode(' | ', $tryOut['reply']['options'])) ?></p>
            <?php endif; ?>
            <p class="field-hint"><strong>Why:</strong> <?= e($tryOut['explain']) ?> (Nothing is counted or saved when you try a question here.)</p>
        </div>
    <?php endif; ?>
</section>

<nav class="admin-tabs" aria-label="Chatbot sections">
    <?php foreach ($tabs as $value => $label): ?>
        <a href="<?= url('views/admin/chatbot.php?tab=' . $value) ?>" class="<?= $tab === $value ? 'active' : '' ?>"
           <?= $tab === $value ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?>
            <?php if ($value !== 'Answers'): ?>
                <span class="tab-count"><?= (int) $questionPage['counts'][$value] ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'Answers'): ?>
    <div class="admin-panel">
        <?php if (empty($answers)): ?>
            <p class="admin-empty">No answers yet. The assistant still answers the built-in topics (hours, booking, prices, orders ...).</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Question</th>
                            <th scope="col">Category</th>
                            <th scope="col">Status</th>
                            <th scope="col">Used</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($answers as $a): ?>
                            <?php $needsDetails = (bool) preg_match('/\[[^\]]*\]/', $a['faq_answer']); ?>
                            <tr>
                                <td>
                                    <strong><?= e($a['faq_question']) ?></strong>
                                    <span class="chatbot-answer-preview"><?= e(mb_strimwidth($a['faq_answer'], 0, 110, '...')) ?></span>
                                </td>
                                <td><?= e($a['faq_category']) ?></td>
                                <td>
                                    <?php if ($needsDetails): ?>
                                        <span class="badge badge-warning">Needs your details</span>
                                    <?php elseif ((int) $a['is_active'] === 1): ?>
                                        <span class="badge badge-success">On</span>
                                    <?php else: ?>
                                        <span class="badge badge-muted">Off</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) $a['times_used'] ?></td>
                                <td class="admin-actions">
                                    <a href="<?= url('views/admin/chatbot_form.php?id=' . (int) $a['faq_id']) ?>" class="btn btn-outline btn-small">Edit</a>
                                    <form action="<?= url('actions/delete_chatbot_answer_action.php') ?>" method="POST"
                                          data-confirm="Delete the answer &quot;<?= e($a['faq_question']) ?>&quot;? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="faq_id" value="<?= (int) $a['faq_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <?php if ($tab === 'Open'): ?>
        <p class="admin-intro">
            Most asked first. Write an answer for real questions; ignore ones that are off-topic.
            Questions can contain personal details, so delete them once they are dealt with.
        </p>
    <?php endif; ?>
    <?php if (empty($questionPage['questions'])): ?>
        <div class="admin-panel"><p class="admin-empty">No questions here.</p></div>
    <?php else: ?>
        <ul class="enquiry-list">
            <?php foreach ($questionPage['questions'] as $q): ?>
                <li class="admin-panel enquiry">
                    <div class="enquiry-head">
                        <h2><?= e($q['question_text']) ?></h2>
                        <span class="muted">
                            Asked <?= (int) $q['times_asked'] ?> time<?= (int) $q['times_asked'] === 1 ? '' : 's' ?>,
                            last on <?= e(date('d M Y, g:i a', strtotime($q['last_asked']))) ?>
                        </span>
                    </div>
                    <div class="review-actions">
                        <?php if ($tab === 'Open'): ?>
                            <a href="<?= url('views/admin/chatbot_form.php?question=' . (int) $q['question_id']) ?>" class="btn btn-primary btn-small">Write an Answer</a>
                        <?php endif; ?>
                        <?php foreach (($tab === 'Open' ? ['ignore' => 'Ignore'] : ['reopen' => 'Move back']) + ['delete' => 'Delete'] as $op => $label): ?>
                            <form action="<?= url('actions/chatbot_question_action.php') ?>" method="POST"
                                  <?= $op === 'delete' ? 'data-confirm="Delete this question?"' : '' ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="question_id" value="<?= (int) $q['question_id'] ?>">
                                <input type="hidden" name="op" value="<?= $op ?>">
                                <input type="hidden" name="from" value="<?= e($tab) ?>">
                                <button type="submit" class="btn <?= $op === 'delete' ? 'btn-danger' : 'btn-outline' ?> btn-small"><?= $label ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>

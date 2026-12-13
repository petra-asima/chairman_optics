<?php
// Model: all SQL for the "Ask us" assistant:
//   co_chatbot_faq        answers that staff write
//   co_chatbot_questions  questions the assistant could not answer
require_once __DIR__ . '/../core/db_class.php';

class ChatbotClass extends Database
{
    // =================================================================
    // Answers (co_chatbot_faq)
    // =================================================================

    /** Answers the assistant may use (switched on only). */
    public function getActiveAnswers(): array
    {
        $result = $this->conn->query(
            'SELECT faq_id, faq_question, faq_keywords, faq_answer, faq_category, link_label, link_url
             FROM co_chatbot_faq WHERE is_active = 1'
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** Every answer for the staff list, grouped by category. */
    public function getAllAnswers(): array
    {
        $result = $this->conn->query(
            'SELECT f.*, s.staff_fname, s.staff_lname
             FROM co_chatbot_faq f
             LEFT JOIN co_staff s ON s.staff_id = f.updated_by
             ORDER BY f.faq_category, f.faq_question'
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** @return array|false */
    public function getAnswer(int $faqId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM co_chatbot_faq WHERE faq_id = ?');
        $stmt->bind_param('i', $faqId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** @return int|false the new faq_id */
    public function addAnswer(array $a, int $staffId)
    {
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_chatbot_faq (faq_question, faq_keywords, faq_answer, faq_category,
                                             link_label, link_url, is_active, updated_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ssssssii', $a['faq_question'], $a['faq_keywords'], $a['faq_answer'], $a['faq_category'],
                              $a['link_label'], $a['link_url'], $a['is_active'], $staffId);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('Chatbot answer not added: ' . $ex->getMessage());
            return false;
        }
    }

    public function updateAnswer(int $faqId, array $a, int $staffId): bool
    {
        try {
            $stmt = $this->conn->prepare(
                'UPDATE co_chatbot_faq
                 SET faq_question = ?, faq_keywords = ?, faq_answer = ?, faq_category = ?,
                     link_label = ?, link_url = ?, is_active = ?, updated_by = ?
                 WHERE faq_id = ?'
            );
            $stmt->bind_param('ssssssiii', $a['faq_question'], $a['faq_keywords'], $a['faq_answer'], $a['faq_category'],
                              $a['link_label'], $a['link_url'], $a['is_active'], $staffId, $faqId);
            $stmt->execute();
            $stmt->close();
            return true;
        } catch (mysqli_sql_exception $ex) {
            log_error('Chatbot answer ' . $faqId . ' not saved: ' . $ex->getMessage());
            return false;
        }
    }

    public function deleteAnswer(int $faqId): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM co_chatbot_faq WHERE faq_id = ?');
        $stmt->bind_param('i', $faqId);
        $stmt->execute();
        $done = $stmt->affected_rows > 0;
        $stmt->close();
        return $done;
    }

    /** Count one more use of an answer (staff see which answers are used most). */
    public function countUse(int $faqId): void
    {
        $stmt = $this->conn->prepare('UPDATE co_chatbot_faq SET times_used = times_used + 1 WHERE faq_id = ?');
        $stmt->bind_param('i', $faqId);
        $stmt->execute();
        $stmt->close();
    }

    // =================================================================
    // Unanswered questions (co_chatbot_questions)
    // =================================================================

    /**
     * Save a question the assistant could not answer. If the same question
     * (same main words) was asked before, only its count goes up. A question
     * staff chose to ignore stays ignored.
     */
    public function logQuestion(string $text, string $key): void
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO co_chatbot_questions (question_text, question_key) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE times_asked = times_asked + 1, last_asked = NOW(),
                                     q_status = IF(q_status = \'Answered\', \'Open\', q_status)'
        );
        $stmt->bind_param('ss', $text, $key);
        $stmt->execute();
        $stmt->close();
    }

    /** Questions with one status, most asked first. */
    public function getQuestions(string $status): array
    {
        $stmt = $this->conn->prepare(
            'SELECT q.*, f.faq_question
             FROM co_chatbot_questions q
             LEFT JOIN co_chatbot_faq f ON f.faq_id = q.faq_id
             WHERE q.q_status = ?
             ORDER BY q.times_asked DESC, q.last_asked DESC
             LIMIT 200'
        );
        $stmt->bind_param('s', $status);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** How many questions have each status. */
    public function countQuestions(): array
    {
        $counts = ['Open' => 0, 'Answered' => 0, 'Ignored' => 0];
        $result = $this->conn->query('SELECT q_status, COUNT(*) AS n FROM co_chatbot_questions GROUP BY q_status');
        foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
            $counts[$row['q_status']] = (int) $row['n'];
        }
        return $counts;
    }

    /** @return array|false */
    public function getQuestion(int $questionId)
    {
        $stmt = $this->conn->prepare('SELECT * FROM co_chatbot_questions WHERE question_id = ?');
        $stmt->bind_param('i', $questionId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** @param int|null $faqId the answer written for it (status 'Answered') */
    public function setQuestionStatus(int $questionId, string $status, ?int $faqId = null): bool
    {
        $stmt = $this->conn->prepare('UPDATE co_chatbot_questions SET q_status = ?, faq_id = ? WHERE question_id = ?');
        $stmt->bind_param('sii', $status, $faqId, $questionId);
        $stmt->execute();
        $done = $stmt->affected_rows > 0;
        $stmt->close();
        return $done;
    }

    public function deleteQuestion(int $questionId): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM co_chatbot_questions WHERE question_id = ?');
        $stmt->bind_param('i', $questionId);
        $stmt->execute();
        $done = $stmt->affected_rows > 0;
        $stmt->close();
        return $done;
    }
}

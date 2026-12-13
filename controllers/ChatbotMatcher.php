<?php
// The "understanding" part of the Ask us assistant: it finds which known
// question a visitor's message is closest to. Plain PHP, no AI service.
//
// How a message is matched, step by step:
//  1. Clean it: lower case, no punctuation ("What're your HOURS??" -> "what re your hours").
//  2. Split it into words, drop filler words (what, is, the, please ...),
//     swap synonyms (specs -> glasses, cost -> price) and cut word endings
//     (lenses -> lens, booking -> book), so different wordings meet.
//  3. Fix typos: a word we do not know is swapped for a known word that is
//     one or two letters different ("apointment" -> "appointment").
//  4. Score every candidate (built-in topics and staff answers). A matching
//     word scores more when it is rare: "glaucoma" says far more than
//     "eye", which appears in many answers (this is called IDF weighting).
//     A whole phrase that matches ("opening hours") earns a bonus.
//  5. Confidence = how much of the message the best candidate explains.
//     High: answer it. Medium: ask "Did you mean ...?". Low: say so.

class ChatbotMatcher
{
    // Confidence needed to answer straight away, and to suggest "Did you mean"
    public const SURE   = 0.5;
    public const MAYBE  = 0.2;

    // Words that carry no meaning on their own. Questions words such as
    // "where" and "how" are here too: phrases like "where are you" and
    // "how long" are still matched as whole phrases.
    private const FILLER = ['a', 'an', 'the', 'is', 'are', 'am', 'was', 'were', 'be', 'been', 'do', 'does', 'did',
        'i', 'me', 'my', 'mine', 'you', 'your', 'yours', 'we', 'us', 'our', 'it', 'its', 'they', 'them', 'he', 'she',
        'what', 'which', 'who', 'how', 'where', 'when', 'why', 'whats', 're', 's', 'll', 've', 'd', 'm',
        'can', 'could', 'would', 'will', 'shall', 'should', 'may', 'might', 'must', 'have', 'has', 'had',
        'to', 'of', 'in', 'on', 'at', 'for', 'from', 'with', 'by', 'about', 'and', 'or', 'but', 'so', 'if', 'than',
        'this', 'that', 'these', 'those', 'there', 'here', 'any', 'some', 'get', 'got', 'want', 'wanted', 'like',
        'please', 'pls', 'plz', 'kindly', 'just', 'also', 'really', 'very', 'much', 'many', 'tell', 'know',
        'need', 'one', 'not', 'no', 'yes', 'ok', 'okay', 'sir', 'madam', 'maam', 'u', 'ur', 'abeg', 'oo', 'o',
        'lot', 'lots', 'alot', 'anymore', 'still', 'now', 'even', 'too', 'again', 'thing', 'things', 'stuff'];

    // Word => the word it means here. Applied before the endings are cut.
    private const SYNONYMS = [
        'specs' => 'glasses', 'spec' => 'glasses', 'spectacles' => 'glasses', 'spectacle' => 'glasses',
        'eyeglasses' => 'glasses', 'eyeglass' => 'glasses',
        'shades' => 'sunglasses', 'sunglass' => 'sunglasses',
        'cost' => 'price', 'costs' => 'price', 'pricing' => 'price', 'prices' => 'price', 'charge' => 'price',
        'charges' => 'price', 'fee' => 'price', 'fees' => 'price', 'rate' => 'price', 'rates' => 'price', 'amount' => 'price',
        'optician' => 'optometrist', 'opticians' => 'optometrist', 'doctor' => 'optometrist', 'doc' => 'optometrist',
        'appt' => 'appointment', 'appts' => 'appointment',
        'children' => 'child', 'kids' => 'child', 'kid' => 'child', 'baby' => 'child', 'babies' => 'child',
        'hrs' => 'hours', 'opened' => 'open', 'opens' => 'open', 'opening' => 'open',
        'closing' => 'close', 'closed' => 'close', 'closes' => 'close',
        'tel' => 'phone', 'telephone' => 'phone', 'mobile' => 'phone', 'cell' => 'phone',
        'e-mail' => 'email', 'mail' => 'email',
        'momo' => 'momo', 'cedis' => 'cedi', 'ghs' => 'cedi',
        'colour' => 'color', 'colours' => 'color', 'colors' => 'color',
        'eyes' => 'eye', 'eyesight' => 'sight', 'vision' => 'sight',
        'test' => 'exam', 'tests' => 'exam', 'testing' => 'exam', 'examination' => 'exam', 'checkup' => 'exam',
    ];

    private array $candidates = [];  // id => ['terms' => [term => true], 'phrases' => [...], 'label' => ...]
    private array $idf        = [];  // term => weight
    private array $vocabulary = [];  // term => true
    private array $labels     = [];  // cleaned label => id (a suggestion button sends its label)
    private float $unknownWeight = 1.0;

    /**
     * Add something the assistant can answer.
     * @param string $id        e.g. 'topic:hours' or 'faq:12'
     * @param string $label     the question shown on a suggestion button
     * @param array  $keywords  words and phrases people use for it
     */
    public function add(string $id, string $label, array $keywords): void
    {
        $terms   = [];
        $phrases = [];
        foreach (array_merge([$label], $keywords) as $keyword) {
            $clean = self::clean($keyword);
            if ($clean === '') {
                continue;
            }
            foreach (self::terms($clean) as $term) {
                $terms[$term] = true;
            }
            // Phrases are compared word for word after the same clean-up
            if (strpos($clean, ' ') !== false && $keyword !== $label) {
                $phrases[] = $clean;
            }
        }
        $this->candidates[$id] = ['terms' => $terms, 'phrases' => $phrases, 'label' => $label];
        $this->labels[self::clean($label)] = $id;
    }

    /** Add extra known words (brand and category names) so typos in them get fixed. */
    public function addWords(array $words): void
    {
        foreach ($words as $word) {
            foreach (self::terms(self::clean($word)) as $term) {
                $this->vocabulary[$term] = true;
            }
        }
    }

    /** The label of a candidate (for "Did you mean" buttons). */
    public function label(string $id): string
    {
        return $this->candidates[$id]['label'] ?? '';
    }

    /**
     * The best matches for a message.
     * @return array [
     *   'exact'   => id if the message is exactly a known label (a button was pressed), else null,
     *   'matches' => [['id' => ..., 'score' => ..., 'confidence' => 0..1, 'words' => [...]], ...] best first,
     *   'terms'   => the cleaned words of the message (after typo fixes),
     *   'unknown' => words that match nothing we know (maybe product names)
     * ]
     */
    public function match(string $message): array
    {
        $this->prepareWeights();
        $clean = self::clean($message);

        if (isset($this->labels[$clean])) {
            return ['exact' => $this->labels[$clean], 'matches' => [], 'terms' => [], 'unknown' => []];
        }

        // Words of the message, with typos fixed against what we know
        $terms   = [];
        $unknown = [];
        foreach (self::terms($clean) as $term) {
            $fixed = isset($this->vocabulary[$term]) ? $term : $this->closestWord($term);
            if ($fixed === null) {
                $unknown[] = $term;
                $terms[]   = $term;
            } else {
                $terms[] = $fixed;
            }
        }
        $terms = array_values(array_unique($terms));
        // Rebuild the text with fixed words too, so phrases still match after a typo
        $fixedText = ' ' . implode(' ', $this->fixAllWords($clean)) . ' ';

        // The total weight of the message: what a perfect match would explain.
        // Unknown words (often names of places or people, e.g. "Korle Bu")
        // count half, and very short unknown words not at all.
        $total = 0.0;
        foreach ($terms as $term) {
            if (isset($this->idf[$term])) {
                $total += $this->idf[$term];
            } elseif (strlen($term) >= 3) {
                $total += $this->unknownWeight * 0.5;
            }
        }

        $matches = [];
        foreach ($this->candidates as $id => $c) {
            $score = 0.0;
            $words = [];
            foreach ($terms as $term) {
                if (isset($c['terms'][$term])) {
                    $score  += $this->idf[$term];
                    $words[] = $term;
                }
            }
            $explained = $score;
            foreach ($c['phrases'] as $phrase) {
                if (strpos($fixedText, ' ' . $phrase . ' ') !== false) {
                    $score += 1.0;   // a whole phrase is strong evidence
                    $words[] = '"' . $phrase . '"';
                }
            }
            if ($score > 0) {
                // A phrase match on a message with no meaningful words
                // (e.g. "where are you") is enough to be sure
                $confidence = $total > 0 ? min(1.0, ($explained + ($score - $explained) * 0.5) / $total) : 1.0;
                $matches[] = ['id' => $id, 'score' => round($score, 2), 'confidence' => round($confidence, 2), 'words' => $words];
            }
        }
        usort($matches, fn($a, $b) => [$b['score'], $b['confidence']] <=> [$a['score'], $a['confidence']]);

        return ['exact' => null, 'matches' => array_slice($matches, 0, 5), 'terms' => $terms, 'unknown' => $unknown];
    }

    // =================================================================
    // Text clean-up (static so the controller can use the same rules)
    // =================================================================

    /** Lower case, letters and numbers only, single spaces. */
    public static function clean(string $text): string
    {
        $text = mb_strtolower($text);
        $text = str_replace(['’', '‘', "'"], '', $text);           // "what's" -> "whats"
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text);
        return trim($text);
    }

    /** The meaningful words of cleaned text: synonyms swapped, endings cut, filler dropped. */
    public static function terms(string $clean): array
    {
        $terms = [];
        foreach (explode(' ', $clean) as $word) {
            if ($word === '' || in_array($word, self::FILLER, true)) {
                continue;
            }
            $word = self::SYNONYMS[$word] ?? $word;
            $terms[] = self::stem($word);
        }
        return $terms;
    }

    /**
     * Cut common English endings so different forms of a word meet:
     *   lenses, lens -> lens     booking, booked, book -> book
     *   glasses, glass -> glass  dilate, dilated -> dilat
     * It does not need to make real words; it only needs to cut the
     * visitor's words and the known words the same way.
     */
    public static function stem(string $word): string
    {
        $length = strlen($word);
        if ($length <= 3 || ctype_digit($word)) {
            return $word;
        }
        if ($length > 4 && substr($word, -3) === 'ies') {
            return substr($word, 0, -3) . 'y';                // pharmacies -> pharmacy
        }
        if ($length >= 6 && substr($word, -3) === 'ing') {
            $word = substr($word, 0, -3);                     // booking -> book
        } elseif ($length >= 6 && substr($word, -2) === 'ed') {
            $word = substr($word, 0, -2);                     // booked -> book
        } elseif (preg_match('/(ss|sh|ch|x)es$/', $word)) {
            $word = substr($word, 0, -2);                     // glasses -> glass
        } elseif (substr($word, -1) === 's' && !preg_match('/(ss|us|is|ns)$/', $word)) {
            $word = substr($word, 0, -1);                     // hours -> hour (but not glass, lens)
        }
        if (strlen($word) > 4 && substr($word, -1) === 'e') {
            $word = substr($word, 0, -1);                     // lense -> lens, dilate -> dilat
        }
        return $word;
    }

    // =================================================================
    // Inside the matcher
    // =================================================================

    /** Work out each word's weight once all candidates are added. */
    private function prepareWeights(): void
    {
        if (!empty($this->idf)) {
            return;
        }
        $count = max(1, count($this->candidates));
        $used  = [];
        foreach ($this->candidates as $c) {
            foreach ($c['terms'] as $term => $yes) {
                $used[$term] = ($used[$term] ?? 0) + 1;
                $this->vocabulary[$term] = true;
            }
        }
        foreach ($used as $term => $n) {
            // Rare words weigh more; a word in every candidate still counts a little
            $this->idf[$term] = log(1 + $count / $n);
        }
        // A word we have never seen counts like a rare one, so a question
        // that is mostly unknown words is not answered with false confidence
        $this->unknownWeight = log(1 + $count);
    }

    /**
     * The known word closest to a misspelt one: at most 1 letter different
     * (2 for words of 8 letters or more), and the same first letter (people
     * rarely get the first letter wrong). Returns null if nothing is close.
     */
    private function closestWord(string $term): ?string
    {
        // Words under 5 letters are not fixed: too many short words are one
        // letter apart ("park" and "part"), so a guess would often be wrong
        $length = strlen($term);
        if ($length < 5 || ctype_digit($term)) {
            return null;
        }
        $allowed = $length >= 8 ? 2 : 1;
        $best = null;
        $bestDistance = $allowed + 1;
        foreach ($this->vocabulary as $word => $yes) {
            $word = (string) $word;   // PHP turns number keys such as "40" into integers
            if ($word[0] !== $term[0] || abs(strlen($word) - $length) > $allowed) {
                continue;
            }
            $distance = levenshtein($term, $word);
            if ($distance < $bestDistance) {
                $best = $word;
                $bestDistance = $distance;
            }
        }
        return $best;
    }

    /** Every word of the text, with typos fixed (filler words kept, for phrases). */
    private function fixAllWords(string $clean): array
    {
        $words = [];
        foreach (explode(' ', $clean) as $word) {
            if ($word === '' || in_array($word, self::FILLER, true) || isset($this->vocabulary[self::stem($word)])) {
                $words[] = $word;
                continue;
            }
            $fixed = $this->closestRawWord($word);
            $words[] = $fixed ?? $word;
        }
        return $words;
    }

    /** Like closestWord, but compares against the raw words used in phrases. */
    private function closestRawWord(string $word): ?string
    {
        if (strlen($word) < 5) {
            return null;
        }
        $allowed = strlen($word) >= 8 ? 2 : 1;
        foreach ($this->candidates as $c) {
            foreach ($c['phrases'] as $phrase) {
                foreach (explode(' ', $phrase) as $raw) {
                    if ($raw !== '' && $raw[0] === $word[0] && levenshtein($raw, $word) <= $allowed && strlen($raw) >= 4) {
                        return $raw;
                    }
                }
            }
        }
        return null;
    }
}

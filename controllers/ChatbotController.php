<?php
// Controller: the "Ask us" assistant on the customer site (a free,
// rule-based chatbot: no AI service, nothing leaves the server).
//
// How a message is answered:
//  1. Safety first: words that may mean an eye emergency always get an
//     "urgent care" answer.
//  2. An invoice number means an order look-up.
//  3. ChatbotMatcher compares the message with everything the assistant
//     knows: the built-in topics below (answered from LIVE data: hours,
//     next free time, prices, delivery, orders) and the answers staff write
//     on the Chatbot Answers page (co_chatbot_faq). It copes with typos,
//     synonyms and different wordings.
//  4. A brand, category or product name gets a short list of matching
//     products with prices.
//  5. If it is not sure, it asks "Did you mean ...?". If it does not know,
//     it says so honestly, offers a person, and saves the question for
//     staff (co_chatbot_questions) so they can add an answer.
//
// It never gives medical advice: the eye-care answers are general
// information and always point to an eye exam or urgent care.
require_once __DIR__ . '/AppointmentController.php';
require_once __DIR__ . '/OrderController.php';
require_once __DIR__ . '/PrescriptionController.php';
require_once __DIR__ . '/ProductController.php';
require_once __DIR__ . '/ChatbotMatcher.php';
require_once __DIR__ . '/../classes/ChatbotClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';

class ChatbotController
{
    // Most order look-ups allowed per visitor in 10 minutes (stops guessing)
    private const TRACK_LIMIT = 5;

    // Most unanswered questions saved per visitor in an hour (stops flooding)
    private const LOG_LIMIT = 20;

    // Words and phrases that may mean an eye emergency, checked as whole
    // words before anything else ("pain" matches, "painting" does not).
    private const URGENT_WORDS = ['sudden', 'suddenly', 'pain', 'painful', 'hurts', 'hurting', 'injury', 'injured',
                                  'chemical', 'chemicals', 'bleeding', 'blood in my eye', 'flashes', 'flashing', 'curtain',
                                  'lost my sight', 'lost vision', 'cant see', 'cannot see anything', 'emergency',
                                  'accident', 'something in my eye', 'hit my eye', 'burn', 'burnt', 'acid'];

    // Built-in topics: name => [the question on its suggestion button, other words people use].
    // Each one is answered by the method "topic" + Name below, from live data.
    private const TOPICS = [
        'track'         => ['Track my order', ['track', 'tracking', 'my order', 'order status', 'where is my order', 'invoice', 'ready yet', 'is it ready', 'my glasses ready', 'collect my glasses']],
        'online'        => ['Online consultation', ['online consult', 'online consultation', 'video', 'video call', 'virtual', 'online appointment', 'from home', 'remote', 'zoom', 'whatsapp call']],
        'book'          => ['Book an eye exam', ['book', 'booking', 'appointment', 'eye exam', 'eye test', 'check my eyes', 'check up', 'see the optometrist', 'see a doctor', 'schedule', 'reserve']],
        'next_slot'     => ['Next free time', ['next free', 'available', 'availability', 'earliest', 'free time', 'free slot', 'soonest', 'slot', 'today appointment', 'tomorrow']],
        'cancel'        => ['Cancel or change an appointment', ['cancel', 'reschedule', 'postpone', 'change my appointment', 'move my appointment', 'cannot come', 'not able to come']],
        'hours'         => ['Opening hours', ['open', 'hours', 'opening hours', 'close', 'what time', 'sunday', 'saturday', 'weekend', 'today', 'public holiday', 'working hours', 'work days']],
        'location'      => ['Where are you?', ['where are you', 'where is the shop', 'location', 'located', 'address', 'direction', 'directions', 'map', 'find you', 'landmark', 'kumasi', 'how do i get there']],
        'contact'       => ['Contact details', ['phone', 'call', 'phone number', 'contact', 'email', 'whatsapp', 'reach you', 'number']],
        'lens_prices'   => ['Lens prices', ['lens', 'lenses', 'lens price', 'coating', 'progressive', 'bifocal', 'single vision', 'blue cut', 'photochromic', 'varifocal', 'price of lenses']],
        'service_prices'=> ['Service prices', ['price', 'how much', 'expensive', 'cheap', 'affordable', 'exam price', 'consultation fee', 'service', 'services', 'eye exam price', 'how much is an eye exam', 'how much is the eye test', 'exam fee']],
        'frames'        => ['Frames', ['frame', 'frames', 'glasses', 'sunglasses', 'buy', 'shop', 'sell', 'stock', 'contact lens', 'products', 'designer', 'brand', 'brands', 'cheapest', 'cheap glasses', 'frame price', 'price of frames', 'how much are frames', 'how much do frames cost', 'glasses price']],
        'prescription'  => ['Order with my prescription', ['prescription', 'upload', 'my own prescription', 'from another', 'other clinic', 'rx', 'hospital prescription', 'use my prescription', 'use a prescription', 'hospital']],
        'delivery'      => ['Delivery', ['deliver', 'delivery', 'shipping', 'send it', 'courier', 'pick up', 'pickup', 'collect', 'collection', 'dispatch']],
        'payment'       => ['Payment', ['pay', 'payment', 'momo', 'mobile money', 'card', 'visa', 'paystack', 'cash', 'deposit', 'balance', 'part payment']],
        'turnaround'    => ['How long do glasses take?', ['how long', 'how many days', 'when will', 'take to make', 'waiting time', 'ready in', 'how soon']],
        'children'      => ["Children's eye care", ['child', 'children', 'kid', 'kids', 'son', 'daughter', 'school', 'school child']],
        'repairs'       => ['Frame repairs', ['repair', 'repairs', 'broken', 'broke', 'fix', 'screw', 'nose pad', 'bent', 'adjust', 'loose', 'snapped']],
        'accessibility' => ['Accessibility', ['wheelchair', 'disability', 'disabled', 'large print', 'accessible', 'accessibility', 'blind', 'deaf', 'sign language', 'ramp', 'stairs']],
        'account'       => ['My account', ['account', 'log in', 'login', 'sign up', 'sign in', 'register', 'password', 'forgot password']],
        'human'         => ['Talk to a person', ['human', 'person', 'staff', 'someone', 'agent', 'talk to', 'speak to', 'real person', 'customer care', 'receptionist']],
        'thanks'        => ['Thank you', ['thank', 'thanks', 'thank you', 'great', 'ok bye', 'goodbye', 'bye', 'medaase', 'helpful']],
        'greeting'      => ['Hello', ['hello', 'hi', 'hey', 'good morning', 'good afternoon', 'good evening', 'akwaaba', 'howdy']],
    ];

    // The buttons shown under the first message and after "I don't know"
    public const MAIN_OPTIONS = ['Book an eye exam', 'Opening hours', 'Track my order', 'Lens prices', 'Where are you?', 'Talk to a person'];

    // Categories for staff answers (Chatbot Answers page)
    public const CATEGORIES = ['Eye health', 'Glasses and lenses', 'Contact lenses', 'Visits', 'Shop and orders', 'About us', 'General'];

    // Live details staff can put in an answer; they are filled in when it is shown
    public const ANSWER_TOKENS = ['{business}', '{phone}', '{email}', '{address}', '{hours}', '{rx_valid}', '{turnaround}'];

    private $chatbot;
    private ?ChatbotMatcher $matcher = null;
    private array $faqs = [];          // faq_id => row, the answers switched on
    private string $explain = '';      // why the last answer was chosen (for the staff "Try it" box)

    public function __construct()
    {
        $this->chatbot = new ChatbotClass();
    }

    /**
     * Answer one message.
     * @param array $session  the visitor's $_SESSION (order look-ups, limits)
     * @param bool  $save     false for the staff "Try it" box: nothing is counted or saved
     * @return array ['replies' => [ ['text' => ..., 'links' => [['label','url'], ...]] ], 'options' => [...]]
     */
    public function reply(string $message, array &$session, bool $save = true): array
    {
        $this->explain = '';
        $clean = ChatbotMatcher::clean($message);
        if ($clean === '') {
            return $this->answer('Please type a question, or choose one of these:', [], self::MAIN_OPTIONS);
        }

        // 1. Safety first: possible eye emergency
        foreach (self::URGENT_WORDS as $word) {
            if (strpos(' ' . $clean . ' ', ' ' . $word . ' ') !== false) {
                $this->explain = 'Emergency word "' . $word . '": the urgent care answer always comes first.';
                return $this->urgent();
            }
        }

        // 2. An invoice number in the message is always an order look-up
        if (preg_match('/inv-\d{4}-\d{5}/i', $message)) {
            $this->explain = 'An invoice number: order look-up.';
            return $this->trackOrder($message, $session);
        }

        // 3. What is the message closest to?
        $matcher = $this->matcher();
        $result  = $matcher->match($message);
        if ($result['exact'] !== null) {
            $this->explain = 'A suggestion button: "' . $matcher->label($result['exact']) . '".';
            return $this->answerFor($result['exact'], $save);
        }
        $best   = $result['matches'][0] ?? null;
        $second = $result['matches'][1] ?? null;
        $sure   = $best !== null && $best['confidence'] >= ChatbotMatcher::SURE;

        // "Good morning, when do you close?" is about the hours, not a
        // greeting: small talk only wins when nothing else fits
        if ($best !== null && in_array($best['id'], ['topic:greeting', 'topic:thanks'], true)) {
            $real = array_values(array_filter($result['matches'],
                fn($m) => !in_array($m['id'], ['topic:greeting', 'topic:thanks'], true) && $m['confidence'] >= ChatbotMatcher::MAYBE));
            if (!empty($real)) {
                [$best, $second, $sure] = [$real[0], $real[1] ?? null, true];
            }
        }

        // 4. A brand named in the message: show that brand's products
        $brand = $this->findBrand($result['terms']);
        if ($brand !== null) {
            $this->explain = 'Brand name "' . $brand['brand_name'] . '".';
            return $this->productAnswer(['brand' => (int) $brand['brand_id']], 'from ' . $brand['brand_name'], 'brand=' . (int) $brand['brand_id']);
        }

        // A word we do not know may be a product name ("lens cleaner"):
        // unless the match is very clear, products that fit come first
        if (!empty($result['unknown']) && ($best === null || $best['confidence'] < 0.8)) {
            $found = $this->searchProducts($result['unknown']);
            if (!empty($found)) {
                $this->explain = 'Product search for: ' . implode(', ', $result['unknown']) . '.';
                return $this->listProducts($found, 'that match "' . implode(' ', $result['unknown']) . '"',
                                           'q=' . rawurlencode($result['unknown'][0]));
            }
        }

        if ($sure) {
            // "Do you sell sunglasses?" is about frames in general: if a
            // shop category is named, show its products instead
            if ($best['id'] === 'topic:frames' && ($cat = $this->findCategory($result['terms'])) !== null) {
                $this->explain = 'Category "' . $cat['cat_name'] . '".';
                return $this->productAnswer(['cat' => (int) $cat['cat_id']], 'in ' . $cat['cat_name'], 'cat=' . (int) $cat['cat_id']);
            }
            $this->explain = $this->explainMatch($best);
            $reply = $this->answerFor($best['id'], $save);
            // Two answers fit almost equally well: offer the other one too
            if ($second !== null && $second['confidence'] >= ChatbotMatcher::SURE && $second['score'] >= $best['score'] * 0.8) {
                array_unshift($reply['options'], $matcher->label($second['id']));
                $reply['options'] = array_values(array_unique($reply['options']));
            }
            return $reply;
        }

        // 5. Not sure. Is a shop category named?
        if (($cat = $this->findCategory($result['terms'])) !== null) {
            $this->explain = 'Category "' . $cat['cat_name'] . '".';
            return $this->productAnswer(['cat' => (int) $cat['cat_id']], 'in ' . $cat['cat_name'], 'cat=' . (int) $cat['cat_id']);
        }

        // 6. Close, but not sure: "Did you mean ...?"
        $saved = $save && $this->saveQuestion($message, $session);
        $maybe = array_filter($result['matches'], fn($m) => $m['confidence'] >= ChatbotMatcher::MAYBE);
        if (!empty($maybe)) {
            $this->explain = 'Not sure (best ' . round($best['confidence'] * 100) . '%): asked "Did you mean".'
                           . ($saved ? ' Saved to Unanswered questions.' : '');
            $labels = array_map(fn($m) => $matcher->label($m['id']), array_slice($maybe, 0, 3));
            return $this->answer("I'm not quite sure what you mean. Did you mean one of these?",
                                 [], array_merge($labels, ['Talk to a person']));
        }

        // 7. No idea: say so honestly
        $this->explain = 'No match.' . ($saved ? ' Saved to Unanswered questions.' : '');
        return $this->answer(
            "Sorry, I don't know the answer to that yet."
            . ($saved ? ' I have passed your question to our team so they can add an answer.' : '')
            . ' You can ask in other words, choose a topic below, or contact us directly.',
            [['Send us a message', url('views/contact.php')]],
            self::MAIN_OPTIONS
        );
    }

    /** Why the last answer was chosen, in plain words (staff "Try it" box). */
    public function lastExplanation(): string
    {
        return $this->explain;
    }

    // =================================================================
    // Matching helpers
    // =================================================================

    /** The matcher, loaded with the built-in topics, staff answers and shop words. */
    private function matcher(): ChatbotMatcher
    {
        if ($this->matcher !== null) {
            return $this->matcher;
        }
        $this->matcher = new ChatbotMatcher();
        foreach (self::TOPICS as $name => [$label, $keywords]) {
            $this->matcher->add('topic:' . $name, $label, $keywords);
        }

        // Staff answers. If the table is missing (database/update_chatbot.sql
        // not run yet), the built-in topics still work.
        try {
            foreach ($this->chatbot->getActiveAnswers() as $faq) {
                $this->faqs[(int) $faq['faq_id']] = $faq;
                $this->matcher->add('faq:' . $faq['faq_id'], $faq['faq_question'], explode(',', $faq['faq_keywords']));
            }
        } catch (mysqli_sql_exception $ex) {
            log_error('Chatbot answers could not be loaded: ' . $ex->getMessage());
        }

        // Brand and category names, so typos in them are fixed too
        $words = array_merge(array_column($this->shopBrands(), 'brand_name'), array_column($this->shopCategories(), 'cat_name'));
        $this->matcher->addWords($words);
        return $this->matcher;
    }

    /** "faq:12" or "topic:hours" -> the answer. */
    private function answerFor(string $id, bool $save): array
    {
        [$kind, $key] = explode(':', $id, 2);
        if ($kind === 'faq') {
            return $this->faqAnswer((int) $key, $save);
        }
        $method = 'topic' . str_replace(' ', '', ucwords(str_replace('_', ' ', $key)));
        return method_exists($this, $method) ? $this->$method() : $this->topicGreeting();
    }

    /** "Matched X (85% sure) on: glaucoma, "eye pressure"" */
    private function explainMatch(array $match): string
    {
        return 'Matched "' . $this->matcher->label($match['id']) . '" (' . round($match['confidence'] * 100) . '% sure) on: '
             . implode(', ', $match['words']) . '.';
    }

    /** A shop brand whose every word is in the message, or null. */
    private function findBrand(array $terms): ?array
    {
        foreach ($this->shopBrands() as $brand) {
            $words = ChatbotMatcher::terms(ChatbotMatcher::clean($brand['brand_name']));
            if (!empty($words) && empty(array_diff($words, $terms))) {
                return $brand;
            }
        }
        return null;
    }

    /** A shop category with at least half of its words in the message, or null. */
    private function findCategory(array $terms): ?array
    {
        foreach ($this->shopCategories() as $cat) {
            $words = ChatbotMatcher::terms(ChatbotMatcher::clean($cat['cat_name']));
            if (!empty($words) && count(array_intersect($words, $terms)) * 2 >= count($words)
                && count(array_intersect($words, $terms)) > 0) {
                return $cat;
            }
        }
        return null;
    }

    /** Shop products whose name, brand or keywords contain any of the words. */
    private function searchProducts(array $words): array
    {
        $products = new ProductController();
        $found = [];
        foreach (array_slice($words, 0, 3) as $word) {
            // Short words are found inside too many names ("lot" in "pilot")
            if (strlen($word) < 4) {
                continue;
            }
            foreach ($products->findShopProducts(['q' => $word], 3) as $p) {
                $found[(int) $p['product_id']] = $p;
            }
        }
        return array_slice($found, 0, 3);
    }

    private function shopBrands(): array
    {
        static $brands = null;
        return $brands ??= (new ProductClass())->getShopBrands();
    }

    private function shopCategories(): array
    {
        static $cats = null;
        return $cats ??= (new ProductClass())->getShopCategories();
    }

    /**
     * Save a question the assistant could not answer, for staff. Long
     * numbers and email addresses are hidden first, so phone numbers are
     * not stored. Returns false if nothing was saved.
     */
    private function saveQuestion(string $message, array &$session): bool
    {
        // Hide personal details FIRST, so they reach neither the text nor the key
        $text = preg_replace('/\S+@\S+/', '[email]', $message);
        $text = preg_replace('/\+?\d[\d\s\-]{5,}\d/', '[number]', $text);

        // The key groups repeats of the same question: its main words, sorted
        $terms = array_filter(ChatbotMatcher::terms(ChatbotMatcher::clean($text)),
                              fn($t) => strlen($t) > 1 && !ctype_digit($t) && $t !== 'number' && $t !== 'email');
        $terms = array_values(array_unique($terms));
        if (empty($terms)) {
            return false;
        }
        $recent = array_filter($session['chatbot_logged'] ?? [], fn($t) => $t > time() - 3600);
        if (count($recent) >= self::LOG_LIMIT) {
            return false;
        }
        $recent[] = time();
        $session['chatbot_logged'] = array_values($recent);

        sort($terms);
        try {
            $this->chatbot->logQuestion(mb_substr(trim($text), 0, 300), mb_substr(implode(' ', $terms), 0, 191));
            return true;
        } catch (mysqli_sql_exception $ex) {
            log_error('Chatbot question not saved: ' . $ex->getMessage());
            return false;
        }
    }

    // =================================================================
    // Answers (each built from live data)
    // =================================================================

    private function urgent(): array
    {
        return $this->answer(
            'If you have sudden loss of sight, eye pain, an eye injury, or a chemical in your eye, please get help straight away: '
            . 'go to the nearest hospital emergency department, or call us now on ' . SITE_PHONE . '. '
            . 'For a chemical, rinse the eye with plenty of clean water while you get help. '
            . "I'm an automatic assistant and can't give medical advice.",
            [['Call us', 'tel:' . preg_replace('/\s+/', '', SITE_PHONE)]],
            ['Book an eye exam', 'Talk to a person']
        );
    }

    private function topicGreeting(): array
    {
        return $this->answer('Hello! I can help with appointments, opening hours, prices, orders and directions. What would you like to know?', [], self::MAIN_OPTIONS);
    }

    private function topicThanks(): array
    {
        return $this->answer("You're welcome! Is there anything else I can help with?", [], self::MAIN_OPTIONS);
    }

    private function topicHours(): array
    {
        [$open, $closed] = AppointmentController::openingHours();
        return $this->answer('Our opening hours: ' . $open . '. ' . $closed . '.', [], ['Book an eye exam', 'Where are you?']);
    }

    private function topicBook(): array
    {
        $slot = (new AppointmentController())->nextFreeSlot();
        $next = $slot
            ? ' The next free time is ' . $this->dayWord($slot['date']) . ' at ' . date('g:i a', strtotime($slot['time'])) . '.'
            : '';
        $online = AppointmentController::onlineOffered()
            ? ' You can choose an in-person visit or an online video consultation.'
            : '';
        return $this->answer('You can book an eye exam online in about a minute.' . $next . $online,
            [['Book an Eye Exam', url('views/book_appointment.php' . ($slot ? '?date=' . $slot['date'] : ''))]],
            ['Online consultation', 'Opening hours']);
    }

    private function topicNextSlot(): array
    {
        return $this->topicBook();
    }

    private function topicOnline(): array
    {
        if (!AppointmentController::onlineOffered()) {
            return $this->answer('We are not offering online consultations at the moment, but you can book a visit to the clinic.',
                [['Book an Eye Exam', url('views/book_appointment.php')]], ['Opening hours']);
        }
        return $this->answer('Yes, we offer online video consultations. ' . setting('online_consult_note')
            . ' Choose "Online video consultation" when you book; we video call you on WhatsApp or send you a link.',
            [['Book a consultation', url('views/book_appointment.php')]], ['Opening hours']);
    }

    private function topicCancel(): array
    {
        return $this->answer('You can cancel an upcoming appointment yourself in My Appointments, then book a new time. Or call us on ' . SITE_PHONE . '.',
            [['My Appointments', url('views/account/my_appointments.php')]], ['Book an eye exam']);
    }

    private function topicLocation(): array
    {
        return $this->answer('We are at ' . SITE_ADDRESS . '.', [['Open in Google Maps', map_link()], ['Contact page', url('views/contact.php')]], ['Opening hours']);
    }

    private function topicContact(): array
    {
        $links = [['Call ' . SITE_PHONE, 'tel:' . preg_replace('/\s+/', '', SITE_PHONE)]];
        if (whatsapp_link() !== '') {
            $links[] = ['Chat on WhatsApp', whatsapp_link()];
        }
        $links[] = ['Send us a message', url('views/contact.php')];
        return $this->answer('You can call us on ' . SITE_PHONE . ' or email ' . SITE_EMAIL . '.', $links, ['Opening hours']);
    }

    private function topicLensPrices(): array
    {
        $choices = (new PrescriptionController())->getLensChoices();
        $lines = [];
        foreach (array_merge($choices['lens_types'], $choices['coatings']) as $lens) {
            $lines[] = $lens['lens_name'] . ': ' . ((float) $lens['lens_price'] > 0 ? money($lens['lens_price']) : 'ask in the shop');
        }
        $list = empty($lines) ? 'Please ask us for lens prices.' : 'Lens prices (added to the frame price): ' . implode('; ', $lines) . '.';
        return $this->answer($list, [['Order glasses online', url('views/prescription_order.php')], ['All services', url('views/services.php#lenses')]], ['Frames', 'Delivery']);
    }

    private function topicServicePrices(): array
    {
        $services = (new ProductController())->getServices();
        $lines = array_map(fn($s) => $s['product_title'] . ': ' . money($s['product_price']), $services);
        $text = empty($lines) ? 'For service prices, please call us on ' . SITE_PHONE . '.' : 'Our service prices: ' . implode('; ', $lines) . '.';
        return $this->answer($text . ' Frames and lenses are priced separately.', [['Services and prices', url('views/services.php')]], ['Lens prices', 'Frames']);
    }

    private function topicFrames(): array
    {
        // The lowest price in the shop, from live data
        $cheapest = (new ProductController())->findShopProducts([], 1, 'price_low');
        $from = empty($cheapest) ? '' : ' Prices in the online shop start from ' . money($cheapest[0]['product_price']) . '.';
        return $this->answer('You can browse our frames, sunglasses and eye care products in the online shop, or order a frame with your prescription lenses.' . $from,
            [['Shop', url('views/all_products.php')], ['Order with prescription', url('views/prescription_order.php')]], ['Lens prices', 'Delivery']);
    }

    private function topicPrescription(): array
    {
        return $this->answer('Yes, you can order glasses with a prescription from another clinic. Upload a clear photo or PDF from the last '
            . PrescriptionController::validPeriodText() . '. Our optometrist checks it before your lenses are made.',
            [['Order with prescription', url('views/prescription_order.php')]], ['Lens prices', 'Book an eye exam']);
    }

    private function topicDelivery(): array
    {
        $text = OrderController::deliveryOffered()
            ? 'You can collect your order at the shop or choose delivery at checkout. '
              . (setting('delivery_info') !== '' ? setting('delivery_info') : 'We will call you to arrange the delivery.')
            : 'At the moment, online orders are collected at the shop. We send you a message when yours is ready.';
        return $this->answer($text, [], ['Payment', 'Track my order']);
    }

    private function topicPayment(): array
    {
        return $this->answer('Online, you pay securely through Paystack by Mobile Money or card. In the shop you can pay by '
            . implode(', ', array_map('strtolower', OrderController::PAYMENT_METHODS)) . '.', [], ['Delivery', 'Track my order']);
    }

    private function topicTurnaround(): array
    {
        $text = setting('glasses_turnaround') !== ''
            ? 'Glasses are usually ready in ' . setting('glasses_turnaround') . '.'
            : 'It depends on the lenses you choose; we will tell you when you order.';
        return $this->answer($text . ' We send you a message as soon as they are ready, and you can track every step online.',
            [['Track an order', url('views/track_order.php')]], ['Track my order']);
    }

    private function topicChildren(): array
    {
        return $this->answer("Yes, we examine children and help them choose frames that fit. " . setting('children_note'),
            [['Book an eye exam', url('views/book_appointment.php')], ["Children's eye care", url('views/services.php#children')]], ['Opening hours']);
    }

    private function topicRepairs(): array
    {
        return $this->answer('Bring your glasses in and we will see what can be done. ' . setting('repairs_note'),
            [['Frame repairs', url('views/services.php#repairs')]], ['Opening hours', 'Where are you?']);
    }

    private function topicAccessibility(): array
    {
        return $this->answer('When you book, you can tell us what support you need (for example step-free access, large print or a sign language interpreter), so we can prepare. '
            . 'The website also has Display options for larger text and high contrast.',
            [['Accessibility', url('views/accessibility.php')], ['Book an eye exam', url('views/book_appointment.php')]], ['Talk to a person']);
    }

    private function topicAccount(): array
    {
        return $this->answer('With an account you can book online, order glasses and see your orders. You can create one in a minute.',
            [['Log in', url('views/login.php')], ['Create an account', url('views/register.php')]], ['Book an eye exam']);
    }

    private function topicHuman(): array
    {
        return $this->topicContact();
    }

    private function topicTrack(): array
    {
        return $this->answer('Please type your invoice number and the phone number used for the order, for example: INV-2026-00012 0241234567', [], []);
    }

    /** A staff-written answer, with its live details filled in. */
    private function faqAnswer(int $faqId, bool $save): array
    {
        $faq = $this->faqs[$faqId] ?? null;
        if ($faq === null) {
            return $this->topicGreeting();
        }
        if ($save) {
            try {
                $this->chatbot->countUse($faqId);
            } catch (mysqli_sql_exception $ex) {
                log_error('Chatbot answer use not counted: ' . $ex->getMessage());
            }
        }
        $links = [];
        if ($faq['link_label'] && $faq['link_url']) {
            $links[] = [$faq['link_label'], self::linkUrl($faq['link_url'])];
        }

        // Suggest up to two other answers from the same category
        $related = [];
        foreach ($this->faqs as $id => $other) {
            if ($id !== $faqId && $other['faq_category'] === $faq['faq_category'] && count($related) < 2) {
                $related[] = $other['faq_question'];
            }
        }
        return $this->answer(self::fillTokens($faq['faq_answer']), $links, array_merge($related, ['Book an eye exam', 'Talk to a person']));
    }

    /** Products from the shop for a brand or category, with prices and links. */
    private function productAnswer(array $filters, string $what, string $shopQuery): array
    {
        $found = (new ProductController())->findShopProducts($filters, 3);
        if (empty($found)) {
            return $this->answer('We have nothing ' . $what . ' in the online shop at the moment. Please call us on '
                . SITE_PHONE . ' to ask what is in the shop.', [['Shop', url('views/all_products.php')]], ['Frames', 'Talk to a person']);
        }
        return $this->listProducts($found, $what, $shopQuery);
    }

    /** "Here are some products ...: A (GH₵ 300.00); B ..." */
    private function listProducts(array $products, string $what, string $shopQuery): array
    {
        $lines = [];
        $links = [];
        foreach ($products as $p) {
            $lines[] = $p['product_title'] . ' (' . money($p['product_price']) . ')';
            $links[] = [$p['product_title'], url('views/single_product.php?id=' . (int) $p['product_id'])];
        }
        $links[] = ['See all in the shop', url('views/all_products.php?' . $shopQuery)];
        return $this->answer('Here are some products ' . $what . ': ' . implode('; ', $lines) . '.', $links, ['Lens prices', 'Delivery']);
    }

    /** {phone}, {hours} ... in a staff answer -> the live details from Business Settings. */
    public static function fillTokens(string $text): string
    {
        return strtr($text, [
            '{business}'   => SITE_NAME,
            '{phone}'      => SITE_PHONE,
            '{email}'      => SITE_EMAIL,
            '{address}'    => SITE_ADDRESS,
            '{hours}'      => AppointmentController::openingHours()[0],
            '{rx_valid}'   => PrescriptionController::validPeriodText(),
            '{turnaround}' => setting('glasses_turnaround') !== '' ? setting('glasses_turnaround') : 'a few days',
        ]);
    }

    /** A link saved with an answer: a page of this site (views/...) or a full https:// address. */
    public static function linkUrl(string $link): string
    {
        return stripos($link, 'https://') === 0 ? $link : url(ltrim($link, '/'));
    }

    /**
     * Look up an order from a message such as "INV-2026-00012 024 123 4567".
     * Uses the same check as the Track Your Order page, and allows only a
     * few tries in 10 minutes so order numbers cannot be guessed.
     */
    private function trackOrder(string $message, array &$session): array
    {
        $recent = array_filter($session['chatbot_tracks'] ?? [], fn($t) => $t > time() - 600);
        if (count($recent) >= self::TRACK_LIMIT) {
            return $this->answer('Too many order look-ups. Please wait a few minutes, or call us on ' . SITE_PHONE . '.', [], []);
        }
        $recent[] = time();
        $session['chatbot_tracks'] = array_values($recent);

        preg_match('/inv-\d{4}-\d{5}/i', $message, $invoice);
        $digits = preg_replace('/inv-\d{4}-\d{5}/i', '', $message);
        preg_match('/(\+?233|0)[\s-]*[235](?:[\s-]*\d){8}/', $digits, $phone);
        if (empty($phone)) {
            return $this->answer('Please add the phone number used for the order after the invoice number, for example: '
                . strtoupper($invoice[0]) . ' 0241234567', [], []);
        }

        $orders = new OrderController();
        $found  = $orders->findForTracking($invoice[0], preg_replace('/[\s-]/', '', $phone[0]));
        if (isset($found['error'])) {
            return $this->answer($found['error'], [['Track Your Order page', url('views/track_order.php')]], ['Talk to a person']);
        }

        // Let this visitor open the tracker page for this order too
        $session['tracked_orders'][] = $found['order_id'];
        $session['tracked_orders'] = array_values(array_unique($session['tracked_orders']));

        $order   = $orders->getTrackedOrder($found['order_id'], null, [$found['order_id']]);
        $balance = round((float) $order['order_total'] - (float) $order['amount_paid'], 2);
        // Each stage in plain words
        $stages = [
            'Pending'   => OrderController::needsLab($order) ? 'received, and our lab will start on it soon' : 'received, and we are getting it ready',
            'Cutting'   => 'in our lab: the lenses are being cut',
            'Fitting'   => 'in our lab: the lenses are being fitted into the frame',
            'Ready'     => $order['delivery_method'] === 'Delivery' ? 'ready and will be delivered soon' : 'ready for collection',
            'Delivered' => 'delivered',
            'Cancelled' => 'cancelled',
        ];
        $status = $stages[$order['order_status']] ?? strtolower($order['order_status']);
        return $this->answer('Order ' . $order['invoice_no'] . ' is ' . $status . '.'
            . ($balance > 0 && $order['order_status'] !== 'Cancelled' ? ' Still to pay: ' . money($balance) . '.' : ''),
            [['See every step', url('views/track_order.php?order=' . (int) $order['order_id'])]], ['Opening hours']);
    }

    // =================================================================
    // Staff: the Chatbot Answers page
    // =================================================================

    public function getAnswers(): array
    {
        return $this->chatbot->getAllAnswers();
    }

    /** @return array|false */
    public function getAnswer(int $faqId)
    {
        return $this->chatbot->getAnswer($faqId);
    }

    /** @return array|false */
    public function getQuestion(int $questionId)
    {
        return $this->chatbot->getQuestion($questionId);
    }

    /** Questions with one status, and how many have each status. */
    public function getQuestionPage(string $status): array
    {
        $status = in_array($status, ['Open', 'Answered', 'Ignored'], true) ? $status : 'Open';
        return ['status' => $status, 'questions' => $this->chatbot->getQuestions($status), 'counts' => $this->chatbot->countQuestions()];
    }

    /** The answer form, trimmed. */
    public function cleanAnswerForm(array $post): array
    {
        return [
            'faq_question' => trim((string) ($post['faq_question'] ?? '')),
            'faq_keywords' => trim(preg_replace('/\s*,\s*/', ', ', (string) ($post['faq_keywords'] ?? '')), ', '),
            'faq_answer'   => trim(str_replace("\r\n", "\n", (string) ($post['faq_answer'] ?? ''))),
            'faq_category' => (string) ($post['faq_category'] ?? ''),
            'link_label'   => trim((string) ($post['link_label'] ?? '')),
            'link_url'     => trim((string) ($post['link_url'] ?? '')),
            'is_active'    => ($post['is_active'] ?? '0') === '1' ? 1 : 0,
        ];
    }

    /** Check the answer form. @return array field => error */
    public function validateAnswer(array $d): array
    {
        $errors = [];
        if (mb_strlen($d['faq_question']) < 5 || mb_strlen($d['faq_question']) > 200) {
            $errors['faq_question'] = 'Write the question in 5 to 200 characters, the way a customer would ask it.';
        }
        if (mb_strlen($d['faq_keywords']) > 500) {
            $errors['faq_keywords'] = 'Keep the other words under 500 characters.';
        }
        if (mb_strlen($d['faq_answer']) < 10 || mb_strlen($d['faq_answer']) > 1500) {
            $errors['faq_answer'] = 'Write an answer of 10 to 1,500 characters.';
        } elseif ($d['is_active'] === 1 && preg_match('/\[[^\]]*\]/', $d['faq_answer'])) {
            // Placeholders such as [Confirm ...] must never reach customers
            $errors['faq_answer'] = 'Replace the text in [square brackets] with the real details before switching this answer on.';
        }
        if (!in_array($d['faq_category'], self::CATEGORIES, true)) {
            $errors['faq_category'] = 'Choose a category.';
        }
        if (($d['link_label'] === '') !== ($d['link_url'] === '')) {
            $errors['link_url'] = 'Fill in both the button text and the link, or leave both empty.';
        } elseif ($d['link_url'] !== '') {
            if (mb_strlen($d['link_label']) > 60) {
                $errors['link_label'] = 'Keep the button text under 60 characters.';
            }
            // Only a page of this site (e.g. views/services.php) or a full https:// address
            $sitePage = preg_match('#^/?[a-z0-9_\-/]+\.php([?\#][a-z0-9_\-=&\#%.]*)?$#i', $d['link_url']) && strpos($d['link_url'], '..') === false;
            $webPage  = stripos($d['link_url'], 'https://') === 0 && filter_var($d['link_url'], FILTER_VALIDATE_URL) && mb_strlen($d['link_url']) <= 255;
            if (!$sitePage && !$webPage) {
                $errors['link_url'] = 'Use a page of this site, such as views/services.php, or a full address starting with https://';
            }
        }
        return $errors;
    }

    /**
     * Add ($faqId 0) or update an answer. If it was written for an
     * unanswered question, that question is marked as answered.
     * @return array ['success' => true, 'message'] or ['success' => false, 'errors']
     */
    public function saveAnswer(array $d, int $staffId, int $faqId = 0, int $questionId = 0): array
    {
        if ($faqId > 0 && !$this->chatbot->getAnswer($faqId)) {
            return ['success' => false, 'errors' => ['form' => 'That answer no longer exists.']];
        }
        $errors = $this->validateAnswer($d);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        $d['link_label'] = $d['link_label'] !== '' ? $d['link_label'] : null;
        $d['link_url']   = $d['link_url'] !== '' ? $d['link_url'] : null;

        if ($faqId > 0) {
            $ok = $this->chatbot->updateAnswer($faqId, $d, $staffId);
        } else {
            $faqId = (int) $this->chatbot->addAnswer($d, $staffId);
            $ok = $faqId > 0;
        }
        if (!$ok) {
            return ['success' => false, 'errors' => ['form' => "We couldn't save the answer. Please try again."]];
        }
        if ($questionId > 0) {
            $this->chatbot->setQuestionStatus($questionId, 'Answered', $faqId);
        }
        (new AuditClass())->log($staffId, 'SAVE', 'Chatbot answer "' . $d['faq_question'] . '"' . ($d['is_active'] ? ' (on)' : ' (off)'),
                                'co_chatbot_faq', $faqId);
        return ['success' => true,
                'message' => $d['is_active'] ? 'Answer saved. The assistant uses it straight away.'
                                             : 'Answer saved, but switched off: the assistant will not use it until you switch it on.'];
    }

    public function deleteAnswer(int $faqId, int $staffId): array
    {
        $faq = $this->chatbot->getAnswer($faqId);
        if (!$faq || !$this->chatbot->deleteAnswer($faqId)) {
            return ['success' => false, 'message' => 'That answer no longer exists.'];
        }
        (new AuditClass())->log($staffId, 'DELETE', 'Chatbot answer "' . $faq['faq_question'] . '"', 'co_chatbot_faq', $faqId);
        return ['success' => true, 'message' => 'Answer deleted.'];
    }

    /** Ignore, re-open or delete an unanswered question. */
    public function updateQuestion(int $questionId, string $op): array
    {
        if (!$this->chatbot->getQuestion($questionId)) {
            return ['success' => false, 'message' => 'That question no longer exists.'];
        }
        if ($op === 'delete') {
            $this->chatbot->deleteQuestion($questionId);
            return ['success' => true, 'message' => 'Question deleted.'];
        }
        if ($op === 'ignore' || $op === 'reopen') {
            $this->chatbot->setQuestionStatus($questionId, $op === 'ignore' ? 'Ignored' : 'Open');
            return ['success' => true, 'message' => $op === 'ignore' ? 'Question ignored. It will not come back as new.' : 'Question moved back to Unanswered.'];
        }
        return ['success' => false, 'message' => 'Unknown action.'];
    }

    /**
     * The staff "Try it" box: what the assistant would answer, and why.
     * Nothing is counted or saved.
     */
    public function tryQuestion(string $message): array
    {
        $session = [];
        $reply = $this->reply(mb_substr($message, 0, 300), $session, false);
        return ['reply' => $reply, 'explain' => $this->explain];
    }

    // =================================================================
    // Helpers
    // =================================================================

    /** One answer: text, optional links [label, url], and suggested next questions. */
    private function answer(string $text, array $links, array $options): array
    {
        return [
            'replies' => [['text' => trim($text), 'links' => array_map(fn($l) => ['label' => $l[0], 'url' => $l[1]], $links)]],
            'options' => $options,
        ];
    }

    /** "today", "tomorrow" or "Friday 28 November" */
    private function dayWord(string $date): string
    {
        if ($date === date('Y-m-d')) {
            return 'today';
        }
        if ($date === date('Y-m-d', strtotime('+1 day'))) {
            return 'tomorrow';
        }
        return date('l j F', strtotime($date));
    }
}

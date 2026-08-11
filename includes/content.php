<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// Central definition of every admin-editable text field, grouped by page. Both the
// public pages (for defaults) and admin/pages.php (to render the edit form) read
// from this single schema so the two never drift apart.
function page_content_schema() {
    return [
        'home' => [
            'hero_subtitle' => ['label' => 'Hero Subtitle', 'type' => 'textarea',
                'default' => 'an authentic Montessori environment where every child learns at their own pace, guided by trained Montessori educators.'],
        ],
        'about' => [
            'welcome_text' => ['label' => "Head of School's Welcome", 'type' => 'textarea',
                'default' => "Welcome to " . SCHOOL_NAME . ". Choosing a school is one of the most important decisions a family makes, and we are honoured that you are considering us. Every visitor tells us the same thing when they walk through our doors: it feels calm. That calm is not an accident — it is the quiet concentration of children absorbed in meaningful work, and it is the clearest sign that authentic Montessori education is taking root. Our doors are always open — come and observe a classroom in session, meet our guides, and see the Montessori difference for yourself."],
            'history_text' => ['label' => 'Our History', 'type' => 'textarea',
                'default' => "Founded by educators passionate about authentic Montessori practice, the school began as a single Casa dei Bambini classroom serving a handful of families. Over the years — through word of mouth from parents who saw their children blossom — we grew into a full community spanning Toddler, Primary and Elementary environments, serving children from 18 months to 12 years. Today our campus houses purpose-built, light-filled classrooms, a school garden, and a library, but the founding conviction is unchanged: children are capable of far more than we usually ask of them, if we simply prepare the right environment."],
            'vision_text' => ['label' => 'Our Vision & Mission', 'type' => 'textarea',
                'default' => "Our vision is a community of confident, self-directed learners who carry the habits of concentration, independence and respect for others well beyond our classrooms. Our mission is to provide an authentic Montessori education — delivered by AMI/AMS-trained guides in properly prepared environments — that nurtures independence, curiosity and respect, preparing children not just for the next stage of school, but for life."],
            'method_text' => ['label' => 'The Montessori Method', 'type' => 'textarea',
                'default' => "Developed by Dr. Maria Montessori over a century ago and refined by generations of educators since, the method is built on scientific observation of how children actually learn — not how we assume they should be taught. In our prepared environments, children choose meaningful work from a carefully sequenced set of materials, develop deep concentration through uninterrupted work periods, and progress at their own pace under the quiet guidance of trained adults who observe far more than they instruct."],
            'clubs_text' => ['label' => 'Clubs & Activities', 'type' => 'textarea',
                'default' => "Beyond the classroom, children enjoy music and movement, art and craft, gardening in our school beds, chess club, introductory coding, French language, swimming, and cultural celebration days that bring families together throughout the year. These activities extend the Montessori philosophy of hands-on, self-directed exploration outside the core curriculum."],
            'policies_text' => ['label' => 'School Policies', 'type' => 'textarea',
                'default' => "Our safeguarding, behaviour, health & safety and admissions policies are available to parents on request and via the parent portal. We review every policy annually with input from staff, and safeguarding training is mandatory for every adult on campus."],
        ],
        'programmes' => [
            'toddler_text' => ['label' => 'Toddler Community', 'type' => 'textarea',
                'default' => "Our Toddler Community offers a gentle first environment away from home, scaled to a toddler's size and pace. Guides focus on language development, independence in dressing, feeding and toileting, gross and fine motor work, and gentle socialisation with peers — all within a calm, home-like environment furnished with low shelves and child-sized tools. Group size stays small and the adult-to-child ratio is generous, so every child is seen and supported as they take their first steps toward independence."],
            'primary_text' => ['label' => 'Primary — Casa dei Bambini', 'type' => 'textarea',
                'default' => "The classic Montessori classroom, and the environment Dr. Montessori herself designed: practical life exercises that build order and concentration, sensorial materials that refine the senses, phonetic literacy leading naturally into reading and writing, and the golden bead mathematics materials that make abstract number concepts concrete. Culture, art and music round out the day. Children work across a three-year mixed-age cycle, so younger children learn by watching older peers, and older children deepen their own understanding by teaching what they know."],
            'elementary_text' => ['label' => 'Elementary', 'type' => 'textarea',
                'default' => 'Elementary children are natural explorers with big questions, and our programme meets them there. Cosmic education begins with the Great Lessons — sweeping, story-based introductions to the origin of the universe, life and human civilisation — which spark research and "going-out" projects that take learning beyond the classroom. Advanced mathematics and language materials build on the Primary foundation, and the curriculum stays aligned with national standards throughout, so children transition smoothly into secondary school when the time comes.'],
        ],
        'leadership' => [
            'intro_text' => ['label' => 'Section Intro', 'type' => 'text',
                'default' => 'Experienced, Montessori-trained leaders guiding our school community'],
            'leader1_name' => ['label' => 'Leader 1 — Name', 'type' => 'text', 'default' => 'Dr. Amara Chukwu'],
            'leader1_title' => ['label' => 'Leader 1 — Title', 'type' => 'text', 'default' => 'Head of School'],
            'leader1_bio' => ['label' => 'Leader 1 — Bio', 'type' => 'textarea',
                'default' => 'AMI-trained Montessorian with over 15 years leading early-childhood programmes across West Africa. Dr. Chukwu holds a doctorate in Education and is a frequent speaker on child-led learning at regional education conferences.'],
            'leader2_name' => ['label' => 'Leader 2 — Name', 'type' => 'text', 'default' => 'Ngozi Adeyemi'],
            'leader2_title' => ['label' => 'Leader 2 — Title', 'type' => 'text', 'default' => 'Director of Primary (Casa)'],
            'leader2_bio' => ['label' => 'Leader 2 — Bio', 'type' => 'textarea',
                'default' => 'Leads our 3–6 environments and oversees guide training and material standards. Ngozi trained at the Montessori Centre International, London, and has spent a decade refining our Casa dei Bambini classrooms.'],
            'leader3_name' => ['label' => 'Leader 3 — Name', 'type' => 'text', 'default' => 'Tunde Bakare'],
            'leader3_title' => ['label' => 'Leader 3 — Title', 'type' => 'text', 'default' => 'Director of Elementary'],
            'leader3_bio' => ['label' => 'Leader 3 — Bio', 'type' => 'textarea',
                'default' => 'Champions cosmic education and national-curriculum alignment for ages 6–12. Tunde previously taught elementary Montessori in Lagos and designed our Great Lessons research-project framework.'],
        ],
        'contact' => [
            'intro_text' => ['label' => 'Intro Text', 'type' => 'textarea',
                'default' => "We'd love to hear from you. Reach out with any questions about admissions, our programmes, or a visit to campus."],
        ],
        'policies' => [
            'safeguarding_text' => ['label' => 'Safeguarding Policy', 'type' => 'textarea',
                'default' => "The safety and wellbeing of every child is our first priority. All staff undergo background checks and mandatory annual safeguarding training. Visitors sign in and are never left unsupervised with children, and every classroom operates a clear-line-of-sight policy. Any concern can be raised confidentially with the Head of School at any time."],
            'conduct_text' => ['label' => 'Code of Conduct', 'type' => 'textarea',
                'default' => "We expect every member of our community — staff, parents and visitors — to treat children and one another with courtesy and respect. Discipline in the classroom follows Montessori principles: natural and logical consequences, redirection, and grace-and-courtesy lessons rather than punitive measures."],
            'health_safety_text' => ['label' => 'Health & Safety Policy', 'type' => 'textarea',
                'default' => "Our campus undergoes regular safety inspections, all staff are trained in first aid and emergency procedures, and every classroom keeps an up-to-date register of allergies and medical needs. Fire and emergency drills are held each term."],
            'admissions_policy_text' => ['label' => 'Admissions Policy', 'type' => 'textarea',
                'default' => "Admission is open to all families regardless of background, offered in order of application subject to age-appropriate space availability. Places are confirmed only once an observation visit and completed application have been received."],
            'anti_bullying_text' => ['label' => 'Anti-Bullying Policy', 'type' => 'textarea',
                'default' => "We take a proactive approach to preventing bullying through grace-and-courtesy lessons, mixed-age community building, and close observation by trained guides. Any reported incident is investigated promptly and addressed with all families involved."],
        ],
    ];
}

function load_page_content(PDO $pdo, $page) {
    static $cache = [];
    if (isset($cache[$page])) return $cache[$page];
    $st = $pdo->prepare("SELECT field_key, content FROM page_content WHERE page = ?");
    $st->execute([$page]);
    return $cache[$page] = $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Admin-editable page content, falling back to the schema default if never edited.
function pc(PDO $pdo, $page, $key) {
    $content = load_page_content($pdo, $page);
    if (isset($content[$key]) && $content[$key] !== '') return $content[$key];
    $schema = page_content_schema();
    return $schema[$page][$key]['default'] ?? '';
}
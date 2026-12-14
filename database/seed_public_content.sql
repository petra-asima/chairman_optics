-- Publish the first Chairman Optics articles and fill in a blank About story.
-- Run after update_public_pages.sql and update_settings.sql on existing sites.
-- Safe to rerun. An existing post or an edited About story is kept.

ALTER TABLE co_blog_posts ADD COLUMN IF NOT EXISTS post_image VARCHAR(255) NULL;

START TRANSACTION;

INSERT INTO co_blog_posts (post_title, post_summary, post_body, post_image, is_published, published_at)
SELECT content.title, content.summary, content.body, content.photo, 1, CURRENT_TIMESTAMP
FROM (
    SELECT 'What to bring to your eye exam' AS title,
           'A short checklist for your visit, from your current glasses to the questions you want to ask.' AS summary,
           CONCAT('Bring the glasses you use now, including any separate pairs for reading, work or driving. If you have a previous prescription or eye exam record, bring a copy or have it available on your phone.', CHAR(10, 10),
                  'Before your visit, write down what you would like to discuss. It helps to describe when you notice a problem, what you are doing at the time and whether it happens while wearing your glasses.', CHAR(10, 10),
                  'When you book, tell us if you need help getting into the clinic, would like the instructions in large print or plan to bring someone with you. Ask at your visit how to get a copy of your prescription.') AS body,
           'images/site/blog-eye-exam.jpg' AS photo, 0 AS display_order
    UNION ALL SELECT 'How to order prescription glasses online',
           'See how to choose a frame, add your prescription and follow your glasses through the lab.',
           CONCAT('Start with a frame that accepts prescription lenses. Open the product page, choose the colour you want and select Add Prescription Lenses.', CHAR(10, 10),
                  'Choose a lens type and any coating you want. Use a prescription saved from your visit if one is available, or upload a clear photo of the complete document. Make sure the writing and values for both eyes are visible.', CHAR(10, 10),
                  'Check the frame, lens options and total before placing your order. Keep your invoice number so you can follow progress on Track Order. If you are unsure which lens option matches your prescription, ask us before placing the order.'),
           'images/site/blog-ordering-glasses.jpg', 1
    UNION ALL SELECT 'Preparing your child for an eye exam',
           'Simple ways to help your child know what to expect and make the visit more comfortable.',
           CONCAT('Tell your child they may be asked to look at letters or pictures and say what they can see. Reassure them that it is fine to say they cannot see something or do not know the answer.', CHAR(10, 10),
                  'Bring their current glasses and any previous eye exam documents you have. If a teacher has noticed difficulty seeing the board or reading, write down what they noticed and when.', CHAR(10, 10),
                  'You can mention support needs when booking. If your child is trying frames, ask what feels comfortable around the nose and ears before you choose a pair.'),
           'images/site/home-child-eyewear.webp', 2
    UNION ALL SELECT 'Finding frames that fit comfortably',
           'What to look for when trying on a new pair, from bridge comfort to how the frame feels behind your ears.',
           CONCAT('Try on the frame and look straight ahead. Notice whether it sits level and feels secure when you look down. The bridge should sit comfortably and the arms should feel comfortable behind your ears.', CHAR(10, 10),
                  'If you already have glasses you like, bring them along. You can also look for the measurements printed inside one of the arms. These are a useful starting point when looking at the frame details in the online shop.', CHAR(10, 10),
                  'Tell us how you plan to wear the glasses. Frames worn all day may feel different from a pair you use only for close work. If the fit is uncertain, try it in the shop and ask about an adjustment.'),
           'images/site/blog-frame-fit.jpg', 3
    UNION ALL SELECT 'What to do when your glasses need a repair',
           'Know what to bring when a screw comes loose, a nose pad goes missing or your frames sit unevenly.',
           CONCAT('If a screw, nose pad or lens comes out, place the glasses and any loose pieces in a case and bring them with you. Knowing where the part came from helps us check what can be repaired.', CHAR(10, 10),
                  'Tell us what happened and where the frame feels loose or uncomfortable. A bent arm, damaged hinge and missing nose pad can need different repairs.', CHAR(10, 10),
                  'We can look at the condition of the frame and explain the available options before work starts. If you have a spare pair, bring it so you have something to use if a part needs to be ordered.'),
           'images/site/blog-frame-repair.jpg', 4
    UNION ALL SELECT 'Questions to ask when choosing lenses',
           'How to talk through the lens options you see in the shop and compare the price of the full pair.',
           CONCAT('Start with your prescription and explain where you will use the glasses most. Reading, working at a desk and wearing them throughout the day may lead to different questions about your options.', CHAR(10, 10),
                  'Ask which lens type matches your prescription and how each coating would affect the price. If you are choosing online, compare the complete total with your chosen frame, lens type and coating selected.', CHAR(10, 10),
                  'Before you order, check what information the clinic needs from you and how you will hear when the glasses are ready. Bring your current glasses if you would like to compare what you have now with the options available.'),
           'images/site/blog-lens-options.jpg', 5
) AS content
WHERE NOT EXISTS (SELECT 1 FROM co_blog_posts AS existing WHERE existing.post_title = content.title)
ORDER BY content.display_order DESC;

INSERT INTO co_settings (setting_key, setting_value)
VALUES ('about_story', CONCAT('Chairman Optics and Lens Centre brings eye examinations, eyewear and prescription lens fitting together in Kumasi. We help adults and children find glasses that suit their prescription and how they use them at school, at work and in everyday life.', CHAR(10, 10),
       'You can book an eye exam, visit the shop to try on frames or order prescription glasses online. Our in-house lab cuts and fits prescription lenses. Once you place an order, you can follow its progress using your invoice number.'))
ON DUPLICATE KEY UPDATE setting_value = IF(TRIM(setting_value) = '', VALUES(setting_value), setting_value);

COMMIT;

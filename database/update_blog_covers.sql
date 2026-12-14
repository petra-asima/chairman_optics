-- Update the original starter covers. Custom covers and article text are preserved.
UPDATE co_blog_posts AS post
JOIN (
    SELECT 'What to bring to your eye exam' AS title, 'images/site/optics-eye-exam.jpg' AS old_cover, 'images/site/blog-eye-exam.jpg' AS new_cover
    UNION ALL SELECT 'How to order prescription glasses online', 'images/site/optics-prescription-glasses.jpg', 'images/site/blog-ordering-glasses.jpg'
    UNION ALL SELECT 'Preparing your child for an eye exam', 'images/site/optics-child-eye-care.jpg', 'images/site/home-child-eyewear.webp'
    UNION ALL SELECT 'Finding frames that fit comfortably', 'images/site/optics-eyewear-display.jpg', 'images/site/blog-frame-fit.jpg'
    UNION ALL SELECT 'What to do when your glasses need a repair', 'images/site/optics-frame-repair.jpg', 'images/site/blog-frame-repair.jpg'
    UNION ALL SELECT 'Questions to ask when choosing lenses', 'images/site/optics-lens-coatings.jpg', 'images/site/blog-lens-options.jpg'
) AS cover ON post.post_title = cover.title AND post.post_image = cover.old_cover
SET post.post_image = cover.new_cover;

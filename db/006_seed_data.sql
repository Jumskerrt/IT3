USE ChuyZ_FindIt;

-- Insert default categories
INSERT INTO categories (category_name, description)
VALUES
    ('Electronics', 'Electronic devices and gadgets'),
    ('Bags', 'School bags, backpacks, and pouches'),
    ('School Supplies', 'Books, notebooks, pens, and other school materials'),
    ('Clothing', 'Clothes, uniforms, and jackets'),
    ('Accessories', 'Watches, jewelry, and personal accessories'),
    ('Others', 'Other lost and found belongings')
ON DUPLICATE KEY UPDATE
    category_name = VALUES(category_name);


-- Insert default administrator account
INSERT INTO users (
    student_number,
    full_name,
    email,
    password,
    role,
    account_status
)
VALUES (
    NULL,
    'ChuyZ Administrator',
    'admin@school.com',
    '$2y$12$eU5kK4En62k42T1e5yyGWuHyCgto8Pz09NJIN9q02Hnu7pNKwPWum',
    'admin',
    'active'
)
ON DUPLICATE KEY UPDATE
    email = VALUES(email);
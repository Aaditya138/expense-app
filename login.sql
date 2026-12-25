BEGIN;
CREATE TABLE users (
    id            INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);
ALTER TABLE expenses         ADD COLUMN user_id INT REFERENCES users(id);
ALTER TABLE members          ADD COLUMN user_id INT REFERENCES users(id);
ALTER TABLE planned_payments ADD COLUMN user_id INT REFERENCES users(id);
ALTER TABLE budgets          ADD COLUMN user_id INT REFERENCES users(id);
-- each user gets their own budgets
ALTER TABLE budgets DROP CONSTRAINT budgets_category_id_month_key;
ALTER TABLE budgets ADD UNIQUE NULLS NOT DISTINCT (user_id, category_id, month);
COMMIT;

-- MySQL grade automation (SPECS §5).
-- The source PDF requires BEFORE UPDATE; BEFORE INSERT is an added safeguard.
-- final_rating is always derived here and never accepted from the client.
-- Any NULL quarter clears a stale final_rating.

DROP TRIGGER IF EXISTS grades_before_insert;
DROP TRIGGER IF EXISTS grades_before_update;

DELIMITER $$
CREATE TRIGGER grades_before_insert BEFORE INSERT ON quarterly_grades
FOR EACH ROW BEGIN
  SET NEW.final_rating = CASE
    WHEN NEW.q1 IS NOT NULL AND NEW.q2 IS NOT NULL
     AND NEW.q3 IS NOT NULL AND NEW.q4 IS NOT NULL
    THEN ROUND((NEW.q1 + NEW.q2 + NEW.q3 + NEW.q4)/4,0)
    ELSE NULL END;
END$$
CREATE TRIGGER grades_before_update BEFORE UPDATE ON quarterly_grades
FOR EACH ROW BEGIN
  SET NEW.final_rating = CASE
    WHEN NEW.q1 IS NOT NULL AND NEW.q2 IS NOT NULL
     AND NEW.q3 IS NOT NULL AND NEW.q4 IS NOT NULL
    THEN ROUND((NEW.q1 + NEW.q2 + NEW.q3 + NEW.q4)/4,0)
    ELSE NULL END;
END$$
DELIMITER ;

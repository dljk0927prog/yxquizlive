-- 添加房间时间限制字段
ALTER TABLE rooms ADD COLUMN IF NOT EXISTS question_time_limit INT DEFAULT 30 COMMENT '每题时间限制（秒），默认30秒';

-- 在答案表中添加回答时间字段（用于计算基于时间的得分）
ALTER TABLE answers ADD COLUMN IF NOT EXISTS answer_time DECIMAL(10,2) DEFAULT NULL COMMENT '回答用时（秒）';

-- 添加索引以提高查询性能
ALTER TABLE answers ADD INDEX IF NOT EXISTS idx_question_time (question_id, answer_time);


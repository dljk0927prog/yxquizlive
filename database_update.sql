-- 数据库更新：支持动态选项（2-10个选项）
-- 运行此文件来更新现有数据库结构

-- Database name kept as yxquizlive (app folder is Online_Quiz)
USE yxquizlive;

-- 添加新字段存储选项（JSON格式）
ALTER TABLE questions 
ADD COLUMN options_json TEXT NULL AFTER question_text;

-- 将现有数据迁移到新格式
UPDATE questions SET options_json = CONCAT(
    '{"A":"', REPLACE(option_a, '"', '\\"'), '",',
    '"B":"', REPLACE(option_b, '"', '\\"'), '",',
    '"C":"', REPLACE(option_c, '"', '\\"'), '",',
    '"D":"', REPLACE(option_d, '"', '\\"'), '"}'
) WHERE options_json IS NULL;

-- 修改correct_answer字段，支持A到J（最多10个选项）
ALTER TABLE questions 
MODIFY COLUMN correct_answer VARCHAR(1) NOT NULL;

-- 修改答案表，支持A到J
ALTER TABLE answers 
MODIFY COLUMN answer VARCHAR(1) NOT NULL;

-- 注意：旧的option_a, option_b, option_c, option_d字段保留以便向后兼容
-- 可以在确认一切正常后删除这些字段


-- Сначала зарегистрируйте пользователя через POST /api/register,
-- затем выполните запрос, подставив адрес зарегистрированной учётной записи.
UPDATE `user` SET `role`='admin' WHERE `email`='admin@example.org';

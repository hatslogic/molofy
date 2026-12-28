SELECT 'CREATE DATABASE molofy_testing'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'molofy_testing')\gexec

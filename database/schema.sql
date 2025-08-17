-- Esquema de base de datos para Velo Web
-- PostgreSQL

-- Crear base de datos si no existe
SELECT 'CREATE DATABASE velo_web'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'velo_web')\gexec

-- Conectar a la base de datos
\c velo_web;

-- Crear extensiones necesarias
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

-- Configurar timezone
SET timezone = 'UTC';

-- Comentario de la base de datos
COMMENT ON DATABASE velo_web IS 'Base de datos para el sistema de gestión de gimnasio Velo Web';

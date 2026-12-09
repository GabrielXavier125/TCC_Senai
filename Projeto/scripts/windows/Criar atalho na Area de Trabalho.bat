@echo off
title SenaiStock - Criar atalho
rem Cria o atalho "SenaiStock" na Area de Trabalho.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0senaistock.ps1" -Acao Atalho

@echo off
title SenaiStock - Restaurar dados
rem Apaga os dados do modo Iniciar SenaiStock e recria os dados de demonstracao.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0senaistock.ps1" -Acao Restaurar

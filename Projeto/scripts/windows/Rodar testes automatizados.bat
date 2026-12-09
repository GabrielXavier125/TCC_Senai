@echo off
title SenaiStock - Testes automatizados
rem Roda os testes automatizados (PHPUnit). Nao altera os dados do sistema.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0senaistock.ps1" -Acao Testes

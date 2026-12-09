@echo off
title SenaiStock
rem Clique duas vezes neste arquivo para abrir o SenaiStock no navegador.
rem Nao precisa abrir o Laragon nem digitar comandos.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0Projeto\scripts\windows\senaistock.ps1" -Acao Iniciar

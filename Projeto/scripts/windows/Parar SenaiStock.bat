@echo off
title SenaiStock - Parar
rem Encerra o SenaiStock caso a janela tenha sido fechada sem pressionar ENTER.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0senaistock.ps1" -Acao Parar

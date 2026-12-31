@echo off
setlocal
cd /d "%~dp0"

if exist "%~dp0.venv\Scripts\activate.bat" call "%~dp0.venv\Scripts\activate.bat"
if not exist "%~dp0.venv\Scripts\activate.bat" if exist "%~dp0..\venv\Scripts\activate.bat" call "%~dp0..\venv\Scripts\activate.bat"
if not exist "%~dp0.venv\Scripts\activate.bat" if not exist "%~dp0..\venv\Scripts\activate.bat" if exist "%~dp0..\.venv\Scripts\activate.bat" call "%~dp0..\.venv\Scripts\activate.bat"

python -m uvicorn main:app --host 127.0.0.1 --port 8000
if errorlevel 1 (
    echo Solver gagal dijalankan. Pastikan FastAPI, Uvicorn, OR-Tools, dan Pydantic terpasang.
    pause
)

# Installation Guide

## 1. Node.js Installation (Required)

The error `npm : O termo 'npm' não é reconhecido` indicates that Node.js is not installed on your system.

**Please follow these steps:**

1.  Go to **[nodejs.org](https://nodejs.org/)**.
2.  Download the **LTS (Long Term Support)** version for Windows.
3.  Run the installer.
    *   **Important**: Ensure the checkbox **"Add to PATH"** is selected during installation.
4.  After installation finishes, **restart your terminal** (PowerShell/CMD) or VS Code.
5.  Verify installation by running:
    ```bash
    node -v
    npm -v
    ```

## 2. Project Setup

Once Node.js is installed, you can proceed with setting up the Nexora Mobile App:

1.  Navigate to the mobile app directory:
    ```bash
    cd mobile-app
    ```
2.  Install dependencies:
    ```bash
    npm install
    ```
3.  Start the application:
    ```bash
    npm start
    ```

## 3. Running Tests

To run the visual regression tests (E2E):

```bash
npm install -g detox-cli
detox build -c android
detox test -c android
```

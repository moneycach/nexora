# Nexora Mobile Application

This is a pixel-perfect native mobile replica of the Nexora web application, built with React Native and Expo.

## Features

- **Pixel-Perfect UI**: Matches the web application's design system using React Native Paper with a custom theme.
- **Real-time Sync**: Implements WatermelonDB for offline-first data persistence and synchronization with the Laravel backend.
- **Native Performance**: Optimized for 60fps animations and transitions.
- **Authentication**: Secure login using Laravel Sanctum API tokens.
- **Modules**:
  - **Dashboard**: Real-time business overview.
  - **Products**: Complete product listing with search and inventory status.

## Architecture

### Tech Stack

- **Framework**: React Native (via Expo)
- **State Management**: React Context / Hooks
- **Database**: WatermelonDB (SQLite)
- **UI Library**: React Native Paper
- **Navigation**: React Navigation v6 (Drawer & Stack)
- **Network**: Axios
- **Real-time**: Pusher-JS (WebSocket)

### Directory Structure

- `src/api`: API clients and authentication logic.
- `src/components`: Reusable UI components (Widgets, Cards, etc.).
- `src/database`: WatermelonDB schema, models, and initialization.
- `src/screens`: Application screens (Login, Dashboard, Products, etc.).
- `src/services`: Background services (Sync, Notifications).
- `src/theme`: Theme configuration (Colors, Fonts) matching the web app.

## Prerequisites

- **Node.js**: Required to run the development server. Download LTS version from [nodejs.org](https://nodejs.org/).

## Setup

1. **Install Dependencies**:
   ```bash
   cd mobile-app
   npm install
   ```

2. **Configure Backend URL**:
   Edit `src/api/client.js` and set `BASE_URL` to your Laravel API endpoint (e.g., your local IP).

3. **Run the App**:
   ```bash
   npm start
   ```

## Synchronization

The app uses an offline-first approach. Changes are saved locally to WatermelonDB and synchronized with the backend via `src/services/SyncService.js`.
- **Pull**: Fetches changes from the server since the `lastPulledAt` timestamp.
- **Push**: Sends local created/updated/deleted records to the server.

## Theme & Design

The theme is defined in `src/theme/colors.js` and `src/theme/index.js`, replicating the colors found in `App\Helpers\ThemeHelper.php`.

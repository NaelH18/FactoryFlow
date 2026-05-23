const { app, BrowserWindow, dialog, shell } = require('electron');
const http = require('http');
const path = require('path');

const APP_URL = 'http://localhost/FactoryFlow/';
const APP_TITLE = "Gestion d'Usines - FactoryFlow";

function checkWampReady(callback) {
  const req = http.get(APP_URL, (res) => {
    callback(res.statusCode < 500);
  });
  req.on('error', () => callback(false));
  req.setTimeout(3000, () => {
    req.destroy();
    callback(false);
  });
}

function createWindow() {
  const win = new BrowserWindow({
    width: 1400,
    height: 900,
    title: APP_TITLE,
    autoHideMenuBar: true,
    webPreferences: {
      contextIsolation: true,
      nodeIntegration: false,
    },
  });

  win.setMenuBarVisibility(false);

  win.webContents.setWindowOpenHandler(({ url }) => {
    shell.openExternal(url);
    return { action: 'deny' };
  });

  checkWampReady((ready) => {
    if (!ready) {
      dialog.showMessageBoxSync(win, {
        type: 'warning',
        title: 'Serveur local indisponible',
        message: "WampServer (ou XAMPP) ne repond pas.",
        detail:
          "Verifiez que l'icone WampServer est verte dans la zone de notification, " +
          "puis relancez l'application.\n\nURL attendue : " + APP_URL,
        buttons: ['OK'],
      });
    }
    win.loadURL(APP_URL);
  });
}

app.whenReady().then(createWindow);

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') app.quit();
});

app.on('activate', () => {
  if (BrowserWindow.getAllWindows().length === 0) createWindow();
});

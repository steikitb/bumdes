const { app, BrowserWindow, dialog, shell } = require('electron');
const { spawn, exec } = require('child_process');
const path = require('path');
const net = require('net');
const fs = require('fs');

let mainWindow;
let phpProcess;

app.setAppUserModelId('com.koperasi.sistem');

const gotTheLock = app.requestSingleInstanceLock();

if (!gotTheLock) {
    app.quit();
} else {
    app.on('second-instance', () => {
        if (mainWindow) {
            if (mainWindow.isMinimized()) mainWindow.restore();
            mainWindow.focus();
        }
    });

    app.on('ready', createWindow);

    app.on('window-all-closed', function () {
        if (process.platform !== 'darwin') app.quit();
    });

    app.on('will-quit', () => {
        backupDatabaseOnExit();
        stopPhp();
    });
}

function backupDatabaseOnExit() {
    try {
        const dbDir = path.join(app.getPath('userData'), 'database');
        const dbPath = path.join(dbDir, 'koperasi.sqlite');
        const backupConfigPath = path.join(dbDir, 'backup_config.json');

        let backupDir = path.join(app.getPath('documents'), 'Backup_Koperasi');

        if (fs.existsSync(backupConfigPath)) {
            try {
                const conf = JSON.parse(fs.readFileSync(backupConfigPath, 'utf8'));
                if (conf.backup_path) backupDir = conf.backup_path;
            } catch (e) {}
        }

        if (!fs.existsSync(backupDir)) {
            fs.mkdirSync(backupDir, { recursive: true });
        }
        if (fs.existsSync(dbPath)) {
            const dateStr = new Date().toISOString().replace(/:/g, '-').split('.')[0];
            const destPath = path.join(backupDir, `koperasi_auto_${dateStr}.sqlite`);
            fs.copyFileSync(dbPath, destPath);
            console.log(`Auto backup berhasil: ${destPath}`);
        }
    } catch (e) {
        console.error('Auto backup gagal:', e);
    }
}

function stopPhp() {
    if (!phpProcess) return;
    if (process.platform === 'win32') {
        exec(`taskkill /pid ${phpProcess.pid} /t /f`, () => {});
    } else {
        try { process.kill(-phpProcess.pid); } catch (e) { try { phpProcess.kill(); } catch (e2) {} }
    }
}

function getFreePort() {
    return new Promise((resolve, reject) => {
        const srv = net.createServer();
        srv.listen(0, '127.0.0.1', () => {
            const port = srv.address().port;
            srv.close(() => resolve(port));
        });
        srv.on('error', reject);
    });
}

// Menunggu port PHP benar-benar LISTENING sebelum window memuat URL.
function waitForServer(port, callback, attempt = 0) {
    if (attempt > 150) {
        callback(new Error('Server PHP tidak merespons pada port ' + port));
        return;
    }
    const client = new net.Socket();
    client.once('connect', () => {
        client.destroy();
        callback(null);
    }).once('error', () => {
        client.destroy();
        setTimeout(() => waitForServer(port, callback, attempt + 1), 200);
    });
    client.connect({ port: port, host: '127.0.0.1' });
}

async function createWindow() {
    const port = await getFreePort();

    const isPackaged = app.isPackaged;
    const baseDir = isPackaged ? process.resourcesPath : __dirname;

    const dbDir = path.join(app.getPath('userData'), 'database');
    if (!fs.existsSync(dbDir)) {
        fs.mkdirSync(dbDir, { recursive: true });
    }

    const dbPath = path.join(dbDir, 'koperasi.sqlite');
    const templateDbPath = path.join(baseDir, 'sistem', 'database', 'koperasi.sqlite');

    if (!fs.existsSync(dbPath)) {
        if (fs.existsSync(templateDbPath)) {
            fs.copyFileSync(templateDbPath, dbPath);
        } else {
            // Instalasi baru tanpa template: buat DB kosong, skema + CoA + user admin
            // dibuat otomatis oleh auto_migrate_database() saat request pertama.
            fs.writeFileSync(dbPath, '');
        }
    }

    const phpExe = process.platform === 'win32' ? 'php.exe' : 'php';
    const phpDir = path.join(baseDir, 'php');
    const bundledPhpPath = path.join(phpDir, phpExe);

    let phpPath = bundledPhpPath;
    if (!fs.existsSync(bundledPhpPath)) {
        if (isPackaged) {
            dialog.showErrorBox('Fatal Error', 'PHP binary tidak ditemukan di:\n' + bundledPhpPath);
            app.quit();
            return;
        }
        phpPath = phpExe; // dev: pakai php dari PATH
    }

    const publikPath = path.join(baseDir, 'publik');
    const routerPath = path.join(publikPath, 'router.php');

    const phpArgs = [];
    const iniPath = path.join(phpDir, 'php.ini');
    if (fs.existsSync(iniPath)) {
        phpArgs.push('-c', iniPath, '-d', `extension_dir=${path.join(phpDir, 'ext')}`);
    }
    phpArgs.push('-S', `127.0.0.1:${port}`, '-t', publikPath, routerPath);

    phpProcess = spawn(phpPath, phpArgs, {
        cwd: publikPath,
        env: { ...process.env, DATABASE_DIR: dbDir, APP_ENV: 'production' },
        detached: process.platform !== 'win32',
        windowsHide: true
    });

    phpProcess.stderr.on('data', (data) => console.log(`PHP Server Log: ${data}`));
    phpProcess.on('error', (err) => {
        dialog.showErrorBox('PHP gagal dijalankan', String(err));
    });

    const iconPath = path.join(publikPath, 'logo.png');

    mainWindow = new BrowserWindow({
        width: 1280,
        height: 800,
        minWidth: 1024,
        minHeight: 700,
        autoHideMenuBar: true,
        title: 'Sistem Akuntansi Koperasi',
        icon: fs.existsSync(iconPath) ? iconPath : undefined,
        webPreferences: {
            nodeIntegration: false,
            contextIsolation: true
        }
    });

    mainWindow.webContents.setWindowOpenHandler(({ url }) => {
        if (/^https?:/i.test(url)) shell.openExternal(url);
        return { action: 'deny' };
    });

    waitForServer(port, (err) => {
        if (err) {
            dialog.showErrorBox('Server tidak siap', err.message);
            app.quit();
            return;
        }
        if (mainWindow) mainWindow.loadURL(`http://127.0.0.1:${port}/`);
    });

    mainWindow.on('closed', function () {
        mainWindow = null;
    });
}

process.on('exit', stopPhp);
process.on('SIGINT', () => app.quit());
process.on('SIGTERM', () => app.quit());

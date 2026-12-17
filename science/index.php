<?php
// Scan the local ./assets directory automatically
$assetsDir = __DIR__ . '/assets';
$experiments = [];

// File extensions teachers might put in experiment folders
$allowedExt = ['pdf', 'ppt', 'pptx', 'odp', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'html'];

function camelToTitle(string $slug): string {
    // Convert "balloonRocket" or "balloonRocket2" -> "Balloon Rocket 2"
    $spaced = preg_replace('/([a-z])([A-Z0-9])/', '$1 $2', $slug);
    return ucwords($spaced);
}

if (is_dir($assetsDir)) {
    $folders = array_diff(scandir($assetsDir), ['.', '..']);
    natcasesort($folders);

    foreach ($folders as $folder) {
        $folderPath = $assetsDir . '/' . $folder;
        if (!is_dir($folderPath) || $folder[0] === '.') {
            continue;
        }

        $files = [];
        $items = array_diff(scandir($folderPath), ['.', '..']);
        natcasesort($items);

        foreach ($items as $item) {
            $itemPath = $folderPath . '/' . $item;
            if (!is_file($itemPath) || $item[0] === '.') {
                continue;
            }
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExt, true)) {
                $files[] = [
                    'name'  => $item,
                    'label' => pathinfo($item, PATHINFO_FILENAME),
                    'ext'   => $ext,
                    'url'   => 'assets/' . rawurlencode($folder) . '/' . rawurlencode($item),
                ];
            }
        }

        $experiments[] = [
            'slug'  => $folder,
            'title' => camelToTitle($folder),
            'files' => $files,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PIO Science Experiments — People Improvement Organization</title>
  <style>
    :root {
      --primary: #0f4c81;
      --primary-light: #e8f1f8;
      --accent: #f59e0b;
      --bg: #f4f6f9;
      --sidebar-bg: #ffffff;
      --border: #dce3ec;
      --text: #1e293b;
      --muted: #64748b;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: var(--bg);
      color: var(--text);
      height: 100vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    /* Top Header */
    header {
      background: var(--primary);
      color: #fff;
      padding: 0.75rem 1.25rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      box-shadow: 0 2px 6px rgba(0,0,0,0.12);
      z-index: 10;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .brand h1 {
      font-size: 1.15rem;
      font-weight: 700;
      letter-spacing: 0.2px;
    }

    .brand span {
      font-size: 0.85rem;
      opacity: 0.85;
      display: block;
    }

    .header-actions {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .btn {
      background: rgba(255,255,255,0.16);
      color: #fff;
      border: 1px solid rgba(255,255,255,0.3);
      padding: 0.4rem 0.75rem;
      border-radius: 6px;
      font-size: 0.85rem;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      transition: background 0.15s;
    }

    .btn:hover { background: rgba(255,255,255,0.28); }
    .btn:disabled { opacity: 0.4; cursor: not-allowed; }

    /* Main Workspace Layout */
    .workspace {
      display: flex;
      flex: 1;
      min-height: 0;
    }

    /* Left Sidebar */
    aside {
      width: 310px;
      min-width: 250px;
      max-width: 380px;
      background: var(--sidebar-bg);
      border-right: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      transition: margin-left 0.2s ease;
    }

    aside.collapsed {
      margin-left: -310px;
    }

    .search-box {
      padding: 0.75rem;
      border-bottom: 1px solid var(--border);
    }

    .search-box input {
      width: 100%;
      padding: 0.5rem 0.75rem;
      border: 1px solid var(--border);
      border-radius: 6px;
      font-size: 0.9rem;
      outline: none;
    }

    .search-box input:focus {
      border-color: var(--primary);
    }

    .folder-list {
      flex: 1;
      overflow-y: auto;
      padding: 0.5rem;
    }

    .folder-item {
      margin-bottom: 0.35rem;
      border-radius: 6px;
      overflow: hidden;
    }

    .folder-btn {
      width: 100%;
      text-align: left;
      background: transparent;
      border: none;
      padding: 0.6rem 0.75rem;
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--text);
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-radius: 6px;
      transition: background 0.12s;
    }

    .folder-btn:hover { background: #f1f5f9; }
    .folder-btn.open { background: var(--primary-light); color: var(--primary); }

    .folder-left {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .count-badge {
      font-size: 0.75rem;
      background: #e2e8f0;
      color: var(--muted);
      padding: 0.1rem 0.45rem;
      border-radius: 999px;
      font-weight: 600;
    }

    .folder-btn.open .count-badge {
      background: var(--primary);
      color: #fff;
    }

    .file-list {
      list-style: none;
      padding: 0.25rem 0 0.4rem 1.35rem;
      display: none;
    }

    .folder-item.expanded .file-list {
      display: block;
    }

    .file-btn {
      width: 100%;
      text-align: left;
      background: transparent;
      border: none;
      padding: 0.45rem 0.65rem;
      margin: 0.15rem 0;
      border-radius: 5px;
      font-size: 0.88rem;
      color: var(--text);
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.4rem;
    }

    .file-btn:hover { background: #f1f5f9; }
    .file-btn.active {
      background: var(--primary);
      color: #fff;
      font-weight: 600;
    }

    .ext-tag {
      font-size: 0.68rem;
      text-transform: uppercase;
      padding: 0.1rem 0.35rem;
      border-radius: 4px;
      background: #e2e8f0;
      color: #334155;
      flex-shrink: 0;
    }

    .file-btn.active .ext-tag {
      background: rgba(255,255,255,0.22);
      color: #fff;
    }

    /* Main Viewer Area */
    main {
      flex: 1;
      display: flex;
      flex-direction: column;
      min-width: 0;
      background: #e9eef4;
    }

    .viewer-bar {
      background: #fff;
      border-bottom: 1px solid var(--border);
      padding: 0.5rem 1rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      font-size: 0.9rem;
    }

    .viewer-title {
      font-weight: 600;
      color: var(--primary);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .viewer-tools {
      display: flex;
      gap: 0.5rem;
      flex-shrink: 0;
    }

    .btn-outline {
      background: #fff;
      color: var(--primary);
      border: 1px solid var(--border);
      padding: 0.32rem 0.65rem;
      border-radius: 5px;
      font-size: 0.82rem;
      cursor: pointer;
      text-decoration: none;
    }

    .btn-outline:hover { background: var(--primary-light); }

    .viewer-stage {
      flex: 1;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }

    .viewer-stage iframe {
      width: 100%;
      height: 100%;
      border: none;
      background: #fff;
    }

    .viewer-stage img {
      max-width: 96%;
      max-height: 96%;
      object-fit: contain;
      border-radius: 6px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.15);
    }

    .placeholder-card {
      background: #fff;
      padding: 2rem 2.5rem;
      border-radius: 12px;
      text-align: center;
      max-width: 480px;
      box-shadow: 0 4px 14px rgba(0,0,0,0.06);
      border: 1px solid var(--border);
    }

    .placeholder-card h2 {
      color: var(--primary);
      margin-bottom: 0.5rem;
      font-size: 1.25rem;
    }

    .placeholder-card p {
      color: var(--muted);
      line-height: 1.5;
      font-size: 0.95rem;
      margin-bottom: 1rem;
    }

    @media (max-width: 768px) {
      aside {
        position: absolute;
        top: 54px;
        bottom: 0;
        left: 0;
        z-index: 20;
        box-shadow: 4px 0 14px rgba(0,0,0,0.15);
      }
    }
  </style>
</head>
<body>

<header>
  <div class="brand">
    <button class="btn" id="toggleSidebarBtn" title="Show/Hide Experiment Folders">☰ Folders</button>
    <div>
      <h1>PIO Science Portal</h1>
      <span>People Improvement Organization • Classroom Experiments</span>
    </div>
  </div>
  <div class="header-actions">
    <button class="btn" id="fullscreenBtn" title="Fullscreen Presentation Mode">⛶ Fullscreen</button>
  </div>
</header>

<div class="workspace">
  <aside id="sidebar">
    <div class="search-box">
      <input type="search" id="searchInput" placeholder="Filter experiments or files..." />
    </div>
    <div class="folder-list" id="folderList"></div>
  </aside>

  <main id="mainPane">
    <div class="viewer-bar" id="viewerBar" style="display:none;">
      <div class="viewer-title" id="viewerTitle">Select a file</div>
      <div class="viewer-tools">
        <a class="btn-outline" id="newTabLink" href="#" target="_blank" rel="noopener">↗ Open in New Tab</a>
        <a class="btn-outline" id="downloadLink" href="#" download>⬇ Download</a>
      </div>
    </div>

    <div class="viewer-stage" id="viewerStage">
      <div class="placeholder-card">
        <h2>Welcome to PIO Science</h2>
        <p>Choose an experiment folder on the left, then click any PDF, slide deck, or worksheet to display it here for your class.</p>
      </div>
    </div>
  </main>
</div>

<script>
  const EXPERIMENTS = <?php echo json_encode($experiments, JSON_UNESCAPED_SLASHES); ?>;

  const folderListEl = document.getElementById('folderList');
  const searchInput = document.getElementById('searchInput');
  const viewerStage = document.getElementById('viewerStage');
  const viewerBar = document.getElementById('viewerBar');
  const viewerTitle = document.getElementById('viewerTitle');
  const newTabLink = document.getElementById('newTabLink');
  const downloadLink = document.getElementById('downloadLink');
  const sidebar = document.getElementById('sidebar');

  let activeFileUrl = null;

  function renderFolders(filterText = '') {
    const query = filterText.trim().toLowerCase();
    folderListEl.innerHTML = '';

    if (!EXPERIMENTS.length) {
      folderListEl.innerHTML = '<p style="padding:1rem;color:#64748b;font-size:0.9rem;">No experiment folders found inside <code>assets/</code>.</p>';
      return;
    }

    EXPERIMENTS.forEach((exp) => {
      const folderMatches = exp.title.toLowerCase().includes(query) || exp.slug.toLowerCase().includes(query);
      const matchingFiles = query
        ? exp.files.filter(f => f.label.toLowerCase().includes(query) || f.name.toLowerCase().includes(query))
        : exp.files;

      if (query && !folderMatches && matchingFiles.length === 0) return;

      const filesToShow = (query && !folderMatches) ? matchingFiles : exp.files;

      const item = document.createElement('div');
      item.className = 'folder-item' + (query ? ' expanded' : '');

      const btn = document.createElement('button');
      btn.className = 'folder-btn' + (query ? ' open' : '');
      btn.innerHTML = `
        <span class="folder-left">
          <span>📁</span>
          <span>${escapeHtml(exp.title)}</span>
        </span>
        <span class="count-badge">${filesToShow.length}</span>
      `;

      btn.addEventListener('click', () => {
        const isOpen = item.classList.toggle('expanded');
        btn.classList.toggle('open', isOpen);
      });

      const ul = document.createElement('ul');
      ul.className = 'file-list';

      if (filesToShow.length === 0) {
        const emptyLi = document.createElement('li');
        emptyLi.style.cssText = 'padding:0.4rem 0.65rem;font-size:0.82rem;color:#94a3b8;';
        emptyLi.textContent = 'Empty folder';
        ul.appendChild(emptyLi);
      } else {
        filesToShow.forEach((file) => {
          const li = document.createElement('li');
          const fBtn = document.createElement('button');
          fBtn.className = 'file-btn' + (file.url === activeFileUrl ? ' active' : '');
          fBtn.innerHTML = `
            <span>${getIcon(file.ext)} ${escapeHtml(file.label)}</span>
            <span class="ext-tag">${escapeHtml(file.ext)}</span>
          `;
          fBtn.addEventListener('click', () => selectFile(exp, file, fBtn));
          li.appendChild(fBtn);
          ul.appendChild(li);
        });
      }

      item.appendChild(btn);
      item.appendChild(ul);
      folderListEl.appendChild(item);
    });
  }

  function selectFile(exp, file, clickedBtn) {
    activeFileUrl = file.url;
    document.querySelectorAll('.file-btn').forEach(b => b.classList.remove('active'));
    clickedBtn.classList.add('active');

    viewerBar.style.display = 'flex';
    viewerTitle.textContent = `${exp.title} — ${file.label}`;
    newTabLink.href = file.url;
    downloadLink.href = file.url;
    downloadLink.setAttribute('download', file.name);

    const absoluteUrl = new URL(file.url, window.location.href).href;

    if (file.ext === 'pdf' || file.ext === 'html') {
      viewerStage.innerHTML = `<iframe src="${file.url}" title="${escapeHtml(file.label)}"></iframe>`;
    } else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(file.ext)) {
      viewerStage.innerHTML = `<img src="${file.url}" alt="${escapeHtml(file.label)}" />`;
    } else if (file.ext === 'mp4') {
      viewerStage.innerHTML = `<video src="${file.url}" controls style="max-width:96%;max-height:96%;"></video>`;
    } else if (['ppt', 'pptx', 'odp'].includes(file.ext)) {
      // Uses Microsoft Office web viewer when online; provides download fallback if offline
      const officeViewer = `https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(absoluteUrl)}`;
      viewerStage.innerHTML = `
        <div style="width:100%;height:100%;display:flex;flex-direction:column;">
          <iframe src="${officeViewer}" title="${escapeHtml(file.label)}"></iframe>
          <div style="background:#fffbeb;border-top:1px solid #fde68a;padding:0.4rem 1rem;font-size:0.82rem;color:#92400e;text-align:center;">
            Tip: Export slides as <strong>.pdf</strong> for instant offline classroom viewing without internet.
          </div>
        </div>`;
    }
  }

  function getIcon(ext) {
    if (ext === 'pdf') return '📄';
    if (['ppt', 'pptx', 'odp'].includes(ext)) return '📊';
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) return '🖼️';
    if (ext === 'mp4') return '🎬';
    return '📎';
  }

  function escapeHtml(str) {
    return str.replace(/[&<>"']/g, m => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  searchInput.addEventListener('input', (e) => renderFolders(e.target.value));

  document.getElementById('toggleSidebarBtn').addEventListener('click', () => {
    sidebar.classList.toggle('collapsed');
  });

  document.getElementById('fullscreenBtn').addEventListener('click', () => {
    const mainPane = document.getElementById('mainPane');
    if (!document.fullscreenElement) {
      mainPane.requestFullscreen().catch(() => {});
    } else {
      document.exitFullscreen();
    }
  });

  // Initial render
  renderFolders();
</script>
</body>
</html>
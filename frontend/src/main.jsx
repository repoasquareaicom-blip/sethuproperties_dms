import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Link, Navigate, Route, Routes, useNavigate } from 'react-router-dom';
import {
  Archive,
  Bell,
  CheckCircle2,
  ChevronRight,
  Download,
  Eye,
  File,
  FileText,
  Folder,
  FolderKanban,
  FolderPlus,
  Home,
  Layers,
  Menu,
  MessageSquare,
  Plus,
  Search,
  Send,
  Shield,
  Sparkles,
  Trash2,
  UploadCloud,
  Users,
  X,
} from 'lucide-react';
import axios from 'axios';
import './styles.css';

const USE_LOCAL_API = import.meta.env.VITE_USE_LOCAL_API === 'true';

const LOCAL_API_URL =
  import.meta.env.VITE_LOCAL_API_URL || 'http://127.0.0.1:8000/api';

const PRODUCTION_API_URL =
  import.meta.env.VITE_PRODUCTION_API_URL || 'https://dmsapi.asquareai.com/api';

const isLocalHost =
  window.location.hostname === 'localhost' ||
  window.location.hostname === '127.0.0.1';

  const API_BASE_URL =
  window.location.hostname === 'localhost' ||
  window.location.hostname === '127.0.0.1'
    ? 'http://127.0.0.1:8000/api'
    : 'https://dmsapi.asquareai.com/api';

console.log("API_BASE_URL =", API_BASE_URL);


const api = axios.create({ baseURL: API_BASE_URL });
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('dms_token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

const statusList = ['New', 'In Progress', 'Review', 'Hold', 'Done', 'Archived'];

function apiError(error, fallback = 'Something went wrong') {
  return error?.response?.data?.message || Object.values(error?.response?.data?.errors || {}).flat()?.[0] || fallback;
}

function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: '2-digit' });
}

function useAuth() {
  const [user, setUser] = useState(() => JSON.parse(localStorage.getItem('dms_user') || 'null'));

  async function login(email, password) {
    const { data } = await api.post('/login', { email, password });
    localStorage.setItem('dms_token', data.token);
    localStorage.setItem('dms_user', JSON.stringify(data.user));
    setUser(data.user);
  }

  function logout() {
    localStorage.clear();
    setUser(null);
  }

  return { user, login, logout };
}

function Login({ auth }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [err, setErr] = useState('');
  const nav = useNavigate();

  async function submit(event) {
    event.preventDefault();
    setErr('');
    try {
      await auth.login(email, password);
      nav('/');
    } catch (error) {
      setErr(apiError(error, 'Invalid login or API not running.'));
    }
  }

  return (
    <div className="loginShell simpleLogin">
      <div className="loginCard">
        <div className="brandMark">DMS</div>
        <h1>Login</h1>
        <form onSubmit={submit}>
          <input value={email} onChange={(event) => setEmail(event.target.value)} placeholder="Username" />
          <input type="password" value={password} onChange={(event) => setPassword(event.target.value)} placeholder="Password" />
          <button>Sign in</button>
          {err && <b className="error">{err}</b>}
        </form>
      </div>
    </div>
  );
}

function Layout({ auth, children }) {
  const [navOpen, setNavOpen] = useState(false);

  function closeNav() {
    setNavOpen(false);
  }

  return (
    <div className={`app ${navOpen ? 'navOpen' : ''}`}>
      <button className="mobileMenu" onClick={() => setNavOpen(true)}><Menu size={20} /></button>
      <aside>
        <div className="logo"><Shield /> DMS Pro</div>
        <button className="navClose" onClick={() => setNavOpen(false)}><X size={18} /></button>
        <nav>
          <Link to="/" onClick={closeNav}><FolderKanban /> Dashboard</Link>
          <Link to="/documents" onClick={closeNav}><FileText /> File Explorer</Link>
          <Link to="/chat" onClick={closeNav}><MessageSquare /> Chat</Link>
          <Link to="/users" onClick={closeNav}><Users /> Users</Link>
        </nav>
      </aside>
      <div className="navScrim" onClick={() => setNavOpen(false)}></div>
      <main>
        <header>
          <div>
            <h2>Project Document Manager</h2>
            <small>Enterprise console</small>
          </div>
          <div className="headerTools">
            <Search />
            <Bell />
            <span>{auth.user?.name}</span>
            <button onClick={auth.logout}>Logout</button>
          </div>
        </header>
        <div className="contentScroll">{children}</div>
      </main>
    </div>
  );
}

function Dashboard() {
  const [projects, setProjects] = useState([]);
  const [selected, setSelected] = useState(null);
  const [name, setName] = useState('');

  useEffect(() => {
    api.get('/projects').then((response) => {
      setProjects(response.data);
      setSelected(response.data[0]);
    }).catch(() => {});
  }, []);

  async function createProject() {
    if (!name.trim()) return;
    const { data } = await api.post('/projects', { name: name.trim(), description: 'Created from console' });
    setProjects([data, ...projects]);
    setSelected(data);
    setName('');
  }

  return (
    <div className="grid">
      <section className="panel wide projectWorkspace">
        <div className="panelHead">
          <div>
            <h3>Projects</h3>
            <small>Create and manage projects</small>
          </div>
          <div className="inline projectCreate">
            <input placeholder="New project name" value={name} onChange={(event) => setName(event.target.value)} />
            <button onClick={createProject}><Plus size={16} />Create</button>
          </div>
        </div>
          <div className="projectMeta simpleProjectMeta"><span>{projects.length} projects</span>{selected&&<span>Selected: {selected.name}</span>}</div>
        <div className="projectTable">
          <div className="projectTableHead"><span>Project</span><span>Docs</span><span>Status</span></div>
          {projects.map((project) => (
            <button className={`projectRow ${selected?.id === project.id ? 'active' : ''}`} onClick={() => setSelected(project)} key={project.id}>
              <b>{project.name}</b>
              <span>{project.documents_count || 0}</span>
              <em>{project.status}</em>
            </button>
          ))}
        </div>
      </section>
    </div>
  );
}

function Hierarchy({ project }) {
  const [modules, setModules] = useState([]);
  const [title, setTitle] = useState('');
  const [subTitles, setSubTitles] = useState({});

  useEffect(() => {
    if (project) api.get(`/projects/${project.id}/modules`).then((response) => setModules(response.data)).catch(() => {});
  }, [project]);

  async function add() {
    if (!title.trim() || !project) return;
    const { data } = await api.post(`/projects/${project.id}/modules`, { name: title.trim() });
    setModules([...modules, data]);
    setTitle('');
  }

  async function addSubModule(module) {
    const name = (subTitles[module.id] || '').trim();
    if (!name || !project) return;
    const { data } = await api.post(`/projects/${project.id}/modules/${module.id}/sub-modules`, { name });
    setModules(modules.map((item) => item.id === module.id ? { ...item, sub_modules: [...(item.sub_modules || []), data] } : item));
    setSubTitles({ ...subTitles, [module.id]: '' });
  }

  return (
    <section className="panel">
      <div className="panelHead"><h3><Layers /> Modules</h3></div>
      {project ? (
        <>
          <div className="inline">
            <input placeholder="Module" value={title} onChange={(event) => setTitle(event.target.value)} />
            <button onClick={add}>Add</button>
          </div>
          <div className="list moduleList">
            {modules.map((module) => (
              <div className="moduleRow" key={module.id}>
                <div><b>{module.name}</b><small>{module.sub_modules?.length || 0} sub modules</small></div>
                <div className="subChips">{(module.sub_modules || []).map((sub) => <span key={sub.id}>{sub.name}</span>)}</div>
                <div className="inline compactInline">
                  <input placeholder="Sub module" value={subTitles[module.id] || ''} onChange={(event) => setSubTitles({ ...subTitles, [module.id]: event.target.value })} />
                  <button onClick={() => addSubModule(module)}>Add</button>
                </div>
              </div>
            ))}
          </div>
        </>
      ) : <p>Select project</p>}
    </section>
  );
}

function ActionBoard({ project }) {
  const [actions, setActions] = useState([]);
  const [modules, setModules] = useState([]);
  const [title, setTitle] = useState('');
  const [moduleId, setModuleId] = useState('');
  const [subModuleId, setSubModuleId] = useState('');

  useEffect(() => {
    if (!project) return;
    api.get(`/projects/${project.id}/actions`).then((response) => setActions(response.data)).catch(() => {});
    api.get(`/projects/${project.id}/modules`).then((response) => {
      setModules(response.data);
      const firstModule = response.data[0];
      setModuleId(firstModule?.id || '');
      setSubModuleId(firstModule?.sub_modules?.[0]?.id || '');
    }).catch(() => {});
  }, [project]);

  const selectedModule = modules.find((module) => String(module.id) === String(moduleId));
  const subModules = selectedModule?.sub_modules || [];

  async function add() {
    if (!title.trim() || !project || !moduleId || !subModuleId) return;
    const { data } = await api.post(`/projects/${project.id}/actions`, {
      title: title.trim(),
      project_module_id: moduleId,
      sub_module_id: subModuleId,
      status: 'New',
    });
    setActions([data, ...actions]);
    setTitle('');
  }

  async function setStatus(action, status) {
    const { data } = await api.patch(`/actions/${action.id}`, { status });
    setActions(actions.map((item) => item.id === action.id ? data : item));
  }

  return (
    <section className="panel wide">
      <div className="panelHead">
        <h3><CheckCircle2 /> Actions & Status</h3>
        <div className="inline actionCreate">
          <select value={moduleId} onChange={(event) => { const next = event.target.value; const mod = modules.find((item) => String(item.id) === String(next)); setModuleId(next); setSubModuleId(mod?.sub_modules?.[0]?.id || ''); }}>
            <option value="">Module</option>
            {modules.map((module) => <option key={module.id} value={module.id}>{module.name}</option>)}
          </select>
          <select value={subModuleId} onChange={(event) => setSubModuleId(event.target.value)}>
            <option value="">Sub module</option>
            {subModules.map((subModule) => <option key={subModule.id} value={subModule.id}>{subModule.name}</option>)}
          </select>
          <input placeholder="New action" value={title} onChange={(event) => setTitle(event.target.value)} />
          <button onClick={add}>Add Action</button>
        </div>
      </div>
      <div className="kanban">
        {statusList.map((status) => (
          <div className="lane" key={status}>
            <b>{status}</b>
            {actions.filter((action) => action.status === status).map((action) => (
              <div className="task" key={action.id}>
                <span>{action.title}</span>
                <small>{action.module?.name || 'Module'} / {action.sub_module?.name || 'Sub module'}</small>
                <select value={action.status} onChange={(event) => setStatus(action, event.target.value)}>
                  {statusList.map((item) => <option key={item}>{item}</option>)}
                </select>
              </div>
            ))}
          </div>
        ))}
      </div>
    </section>
  );
}

function flattenFolders(nodes, depth = 0) {
  return nodes.flatMap((node) => [{ ...node, depth }, ...flattenFolders(node.children || [], depth + 1)]);
}

function findFolder(nodes, id) {
  for (const node of nodes) {
    if (node.id === id) return node;
    const child = findFolder(node.children || [], id);
    if (child) return child;
  }
  return null;
}

function FolderTree({ folders, selectedFolder, setSelectedFolder }) {
  return (
    <div className="tree">
      <button className={!selectedFolder ? 'treeRow active' : 'treeRow'} onClick={() => setSelectedFolder(null)}><Home size={16} /> All Documents</button>
      {folders.map((folder) => <FolderNode key={folder.id} folder={folder} level={0} selectedFolder={selectedFolder} setSelectedFolder={setSelectedFolder} />)}
    </div>
  );
}

function FolderNode({ folder, level, selectedFolder, setSelectedFolder }) {
  const [open, setOpen] = useState(true);
  return (
    <>
      <div className={`treeRow ${selectedFolder?.id === folder.id ? 'active' : ''}`} style={{ paddingLeft: 14 + level * 18 }}>
        <button className="twisty" onClick={() => setOpen(!open)}><ChevronRight className={open ? 'rot' : ''} size={14} /></button>
        <button onClick={() => setSelectedFolder(folder)}><Folder size={16} /> {folder.name}</button>
      </div>
      {open && (folder.children || []).map((child) => <FolderNode key={child.id} folder={child} level={level + 1} selectedFolder={selectedFolder} setSelectedFolder={setSelectedFolder} />)}
    </>
  );
}

function UploadModal({ projects, folders, selectedFolder, selectedProjectId, onClose, onUploaded }) {
  const [projectId, setProjectId] = useState(selectedProjectId || '');
  const [folderId, setFolderId] = useState(selectedFolder?.id || '');
  const [files, setFiles] = useState([]);
  const [comment, setComment] = useState('');
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState('');
  const flat = useMemo(() => flattenFolders(folders), [folders]);

  async function upload() {
    setErr('');
    if (!files.length) {
      setErr('Select at least one file.');
      return;
    }

    setBusy(true);
    try {
      const form = new FormData();
      files.forEach((file) => form.append('files[]', file));
      if (projectId) form.append('project_id', projectId);
      if (folderId) form.append('folder_id', folderId);
      if (comment.trim()) form.append('comment', comment.trim());
      const { data } = await api.post('/documents', form, { headers: { 'Content-Type': 'multipart/form-data' } });
      onUploaded(data);
      onClose();
    } catch (error) {
      setErr(apiError(error, 'Upload failed. Check file size and folder selection.'));
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="modalBackdrop">
      <div className="modal">
        <div className="modalHead"><h3>Upload documents</h3><button onClick={onClose}><X size={18} /></button></div>
        {err && <div className="notice errorNotice">{err}</div>}
        <label>Project</label>
        <select value={projectId} onChange={(event) => setProjectId(event.target.value)}>
          <option value="">No project</option>
          {projects.map((project) => <option key={project.id} value={project.id}>{project.name}</option>)}
        </select>
        <label>Folder</label>
        <select value={folderId} onChange={(event) => setFolderId(event.target.value)}>
          <option value="">Root / No folder</option>
          {flat.map((folder) => <option key={folder.id} value={folder.id}>{'-- '.repeat(folder.depth)}{folder.name}</option>)}
        </select>
        <label>Comment</label>
        <textarea value={comment} onChange={(event) => setComment(event.target.value)} placeholder="Initial review note or upload context" />
        <div className="drop">
          <UploadCloud />
          <b>Select documents</b>
          <input multiple type="file" onChange={(event) => setFiles([...event.target.files])} />
          <small>{files.length ? files.map((file) => file.name).join(', ') : 'PDF, Word, Excel, images and other files'}</small>
        </div>
        <button className="fullBtn" onClick={upload} disabled={busy}>{busy ? 'Uploading...' : 'Upload all'}</button>
      </div>
    </div>
  );
}

function Documents() {
  const [projects, setProjects] = useState([]);
  const [projectId, setProjectId] = useState('');
  const [folders, setFolders] = useState([]);
  const [docs, setDocs] = useState([]);
  const [selectedFolder, setSelectedFolder] = useState(null);
  const [showUpload, setShowUpload] = useState(false);
  const [newFolder, setNewFolder] = useState('');
  const [activeDoc, setActiveDoc] = useState(null);
  const [comment, setComment] = useState('');
  const [filter, setFilter] = useState('active');
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState('');
  const noticeTimer = useRef(null);
  const [replaceComment, setReplaceComment] = useState('');
  const [replaceBusy, setReplaceBusy] = useState(false);
  const [docInsight, setDocInsight] = useState(null);
  const [docInsightBusy, setDocInsightBusy] = useState(false);
  const detailRef = useRef(null);

  function showNotice(msg) {
    setNotice(msg);
    clearTimeout(noticeTimer.current);
    noticeTimer.current = setTimeout(() => setNotice(''), 4000);
  }

  useEffect(() => {
    api.get('/projects').then((response) => setProjects(response.data)).catch(() => {});
  }, []);

  useEffect(() => {
    reload();
  }, [projectId]);

  async function reload() {
    setBusy(true);
    setNotice('');
    try {
      const params = projectId ? { project_id: projectId } : {};
      const [folderResponse, documentResponse] = await Promise.all([
        api.get('/folders', { params }),
        api.get('/documents', { params }),
      ]);
      setFolders(folderResponse.data);
      setDocs(documentResponse.data);
      if (selectedFolder && !findFolder(folderResponse.data, selectedFolder.id)) setSelectedFolder(null);
    } catch (error) {
      setNotice(apiError(error, 'Unable to load documents.'));
    } finally {
      setBusy(false);
    }
  }

  const folderDocs = useMemo(() => selectedFolder ? docs.filter((doc) => doc.folder_id === selectedFolder.id) : docs, [docs, selectedFolder]);
  const visibleDocs = folderDocs.filter((doc) => filter === 'all' || doc.status === filter);

  async function createFolder() {
    const name = newFolder.trim();
    if (!name) {
      showNotice('Enter a folder name first.');
      return;
    }

    setBusy(true);
    setNotice('');
    try {
      await api.post('/folders', { name, parent_id: selectedFolder?.id || null, project_id: projectId || null });
      setNewFolder('');
      await reload();
      showNotice('Folder created.');
    } catch (error) {
      showNotice(apiError(error, 'Folder could not be created.'));
    } finally {
      setBusy(false);
    }
  }

  async function openDocument(doc) {
    const response = await api.get(`/documents/${doc.id}/view`, { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([response.data], { type: doc.mime || 'application/octet-stream' }));
    window.open(url, '_blank');
  }

  async function downloadDocument(doc) {
    const response = await api.get(`/documents/${doc.id}/download`, { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([response.data]));
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = doc.original_name || doc.title;
    anchor.click();
    URL.revokeObjectURL(url);
  }

  async function act(doc, mode) {
    await api.post(`/documents/${doc.id}/${mode}`);
    await reload();
    if (activeDoc?.id === doc.id) setActiveDoc(null);
  }

  async function addComment() {
    if (!comment.trim() || !activeDoc) return;
    const { data } = await api.post(`/documents/${activeDoc.id}/comments`, { body: comment.trim() });
    const updated = { ...activeDoc, comments: [data, ...(activeDoc.comments || [])], latest_comment: data };
    setActiveDoc(updated);
    setDocs(docs.map((doc) => doc.id === activeDoc.id ? updated : doc));
    setComment('');
  }

  async function replaceDocument(file) {
    if (!file || !activeDoc) return;
    setReplaceBusy(true);
    setNotice('');
    try {
      const form = new FormData();
      form.append('file', file);
      if (replaceComment.trim()) form.append('comment', replaceComment.trim());
      const { data } = await api.post(`/documents/${activeDoc.id}/replace`, form, { headers: { 'Content-Type': 'multipart/form-data' } });
      setActiveDoc(data);
      setDocs(docs.map((doc) => doc.id === data.id ? data : doc));
      setReplaceComment('');
      showNotice(`Version ${data.version_number} uploaded.`);
    } catch (error) {
      showNotice(apiError(error, 'Could not replace this document.'));
    } finally {
      setReplaceBusy(false);
    }
  }

  function selectDocument(doc) {
    setActiveDoc(doc);
    setDocInsight(null);
    window.setTimeout(() => {
      if (detailRef.current) detailRef.current.scrollTop = 0;
    }, 0);
  }

  async function summarizeDocument() {
    if (!activeDoc) return;
    setDocInsightBusy(true);
    setDocInsight(null);
    try {
      const { data } = await api.post(`/documents/${activeDoc.id}/ai-summary`);
      setDocInsight(data);
    } catch (error) {
      setDocInsight({ error: apiError(error, 'AI summary could not be generated.') });
    } finally {
      setDocInsightBusy(false);
    }
  }

  return (
    <div className="explorerShell">
      <section className="explorerTop">
        <div>
          <h1>Document File Explorer</h1>
          <small>Folder hierarchy, multi-upload, preview, comments, archive and delete workflow.</small>
        </div>
        <div className="explorerTools">
          <select value={projectId} onChange={(event) => { setProjectId(event.target.value); setSelectedFolder(null); setActiveDoc(null); }}>
            <option value="">All projects</option>
            {projects.map((project) => <option key={project.id} value={project.id}>{project.name}</option>)}
          </select>
          <button onClick={() => setShowUpload(true)}><UploadCloud size={17} />Upload</button>
        </div>
      </section>

      <div className="explorerGrid">
        <section className="explorerSide">
          <div className="folderCreate">
            <input
              value={newFolder}
              onChange={(event) => setNewFolder(event.target.value)}
              onKeyDown={(event) => { if (event.key === 'Enter') createFolder(); }}
              placeholder={selectedFolder ? `Folder inside ${selectedFolder.name}` : 'New root folder'}
            />
            <button className="iconBtn" title="Create folder" onClick={createFolder} disabled={busy}><FolderPlus size={17} /></button>
          </div>
          <FolderTree folders={folders} selectedFolder={selectedFolder} setSelectedFolder={(folder) => { setSelectedFolder(folder); setActiveDoc(null); }} />
        </section>

        <section className="filePanel">
          <div className="breadcrumb">
            <Folder size={18} />
            <span>{selectedFolder?.path_cache || selectedFolder?.name || 'All Documents'}</span>
            <select value={filter} onChange={(event) => setFilter(event.target.value)}>
              <option value="active">Active</option>
              <option value="archived">Archived</option>
              <option value="all">All</option>
            </select>
          </div>
          {notice && <div className={`notice ${notice.includes('created') || notice.includes('complete') || notice.includes('uploaded') ? 'okNotice' : 'errorNotice'}`}>{notice}</div>}
          <div className="fileTable">
            <div className="fileHead"><span>Name</span><span>Size</span><span>Version</span><span>Created</span><span>Actions</span></div>
            {busy && !visibleDocs.length ? (
              <div className="emptyState inlineEmpty"><b>Loading documents...</b></div>
            ) : visibleDocs.length ? visibleDocs.map((doc) => (
              <div className={`fileRow ${activeDoc?.id === doc.id ? 'selected' : ''}`} key={doc.id} onClick={() => selectDocument(doc)}>
                <span className="fileName"><File size={18} /><b>{doc.title}</b><small>{doc.folder?.path_cache || doc.folder?.name || 'Root'} - Tap to view details</small></span>
                <span>{doc.size_label}</span>
                <span><em className={doc.status}>v{doc.version_number || 1}</em></span>
                <span>{formatDate(doc.created_at)}</span>
                <span className="fileActions">
                  <button title="Open" onClick={(event) => { event.stopPropagation(); openDocument(doc); }}><Eye size={15} /></button>
                  <button title="Download" onClick={(event) => { event.stopPropagation(); downloadDocument(doc); }}><Download size={15} /></button>
                  <button title={doc.status === 'archived' ? 'Restore' : 'Archive'} onClick={(event) => { event.stopPropagation(); act(doc, doc.status === 'archived' ? 'restore' : 'archive'); }}><Archive size={15} /></button>
                  <button title="Delete" onClick={(event) => { event.stopPropagation(); act(doc, 'delete'); }}><Trash2 size={15} /></button>
                </span>
              </div>
            )) : (
              <div className="emptyState inlineEmpty"><FileText /><b>No documents here</b><span>Upload documents or choose another folder/filter.</span></div>
            )}
          </div>
        </section>

        <section className="detailPane" ref={detailRef}>
          {activeDoc ? (
            <>
              <div className="docIcon"><FileText size={42} /></div>
              <h3>{activeDoc.title}</h3>
              <p>{activeDoc.original_name}</p>
              <div className="meta"><span>{activeDoc.mime || 'file'}</span><span>{activeDoc.size_label}</span><span>{activeDoc.status}</span><span>v{activeDoc.version_number || 1}</span><span>{formatDate(activeDoc.created_at)}</span></div>
              <div className="detailActions">
                <button onClick={() => openDocument(activeDoc)}><Eye size={16} />Open</button>
                <button className="secondary" onClick={() => downloadDocument(activeDoc)}><Download size={16} />Download</button>
              </div>
              <button className="aiBtn" onClick={summarizeDocument} disabled={docInsightBusy}><Sparkles size={16} />{docInsightBusy ? 'Summarising...' : 'AI Summary'}</button>
              {docInsight && (
                <div className={`aiInsight ${docInsight.error ? 'errorNotice' : ''}`}>
                  <b>{docInsight.error ? 'AI unavailable' : `AI insight (${docInsight.provider})`}</b>
                  <p>{docInsight.error || docInsight.summary}</p>
                </div>
              )}
              <h4>Replace Document</h4>
              <div className="replaceBox">
                <textarea value={replaceComment} onChange={(event) => setReplaceComment(event.target.value)} placeholder="Version note" />
                <label className="replaceUpload">
                  <UploadCloud size={16} /> {replaceBusy ? 'Uploading...' : 'Upload new version'}
                  <input type="file" disabled={replaceBusy} onChange={(event) => replaceDocument(event.target.files?.[0])} />
                </label>
              </div>
              <h4>Versions</h4>
              <div className="versions">
                {(activeDoc.versions || []).map((version) => (
                  <div className="versionRow" key={version.id}>
                    <b>v{version.version_number}</b>
                    <span>{version.original_name}</span>
                    <small>{formatDate(version.created_at)} - {version.size_label}</small>
                  </div>
                ))}
              </div>
              <h4>Comments</h4>
              <div className="commentBox">
                <textarea value={comment} onChange={(event) => setComment(event.target.value)} placeholder="Add document comment..." />
                <button onClick={addComment}>Add</button>
              </div>
              <div className="comments">
                {(activeDoc.comments || []).map((item) => <div className="comment" key={item.id}><b>{item.user?.name || 'User'}</b><p>{item.body}</p><small>{item.created_at}</small></div>)}
              </div>
            </>
          ) : (
            <div className="emptyState"><FileText /><b>Select a document</b><span>Preview details, comments and actions will show here.</span></div>
          )}
        </section>
      </div>

      {showUpload && (
        <UploadModal
          projects={projects}
          folders={folders}
          selectedFolder={selectedFolder}
          selectedProjectId={projectId}
          onClose={() => setShowUpload(false)}
          onUploaded={(newDocs) => { setDocs([...newDocs, ...docs]); reload(); showNotice('Upload complete.'); }}
        />
      )}
    </div>
  );
}

function Chat() {
  const [topics, setTopics] = useState([]);
  const [topicStatus, setTopicStatus] = useState('active');
  const [activeTopic, setActiveTopic] = useState(null);
  const [newTopic, setNewTopic] = useState('');
  const [topicError, setTopicError] = useState('');
  const [messages, setMessages] = useState([]);
  const [body, setBody] = useState('');
  const [chatInsight, setChatInsight] = useState(null);
  const [chatInsightBusy, setChatInsightBusy] = useState(false);

  useEffect(() => {
    loadTopics();
  }, [topicStatus]);

  useEffect(() => {
    if (activeTopic) {
      setChatInsight(null);
      loadMessages(activeTopic.title);
    }
  }, [activeTopic]);

  async function loadTopics() {
    const { data } = await api.get('/chat/topics', { params: { status: topicStatus } });
    setTopics(data);
    setActiveTopic((current) => current && data.find((topic) => topic.id === current.id) ? current : data[0] || null);
    if (!data.length) setMessages([]);
  }

  async function loadMessages(topicTitle) {
    const { data } = await api.get('/chat', { params: { topic: topicTitle } });
    setMessages(data);
  }

  async function createTopic() {
    const title = newTopic.trim();
    if (!title) return;
    setTopicError('');
    const existing = topics.find((topic) => topic.title.toLowerCase() === title.toLowerCase());
    if (existing) {
      setActiveTopic(existing);
      setTopicError('This topic already exists.');
      return;
    }

    try {
      const { data } = await api.post('/chat/topics', { title });
      setNewTopic('');
      setTopicStatus('active');
      await loadTopics();
      setActiveTopic(data);
    } catch (error) {
      setTopicError(apiError(error, 'Topic could not be created.'));
    }
  }

  async function toggleTopic(topic) {
    await api.post(`/chat/topics/${topic.id}/${topic.status === 'closed' ? 'reopen' : 'close'}`);
    await loadTopics();
  }

  async function send() {
    if (!body.trim() || !activeTopic || activeTopic.status === 'closed') return;
    const { data } = await api.post('/chat', { topic: activeTopic.title, body: body.trim() });
    setMessages([data, ...messages]);
    setBody('');
  }

  async function summarizeChat() {
    if (!activeTopic) return;
    setChatInsightBusy(true);
    setChatInsight(null);
    try {
      const { data } = await api.post(`/chat/topics/${activeTopic.id}/ai-summary`);
      setChatInsight(data);
    } catch (error) {
      setChatInsight({ error: apiError(error, 'AI summary could not be generated.') });
    } finally {
      setChatInsightBusy(false);
    }
  }

  return (
    <section className="chatWorkspace">
      <section className="topicPane">
        <div className="topicCreate">
          <input value={newTopic} onChange={(event) => { setNewTopic(event.target.value); setTopicError(''); }} onKeyDown={(event) => { if (event.key === 'Enter') createTopic(); }} placeholder="New topic" />
          <button className="iconBtn" onClick={createTopic}><Plus size={16} /></button>
        </div>
        {topicError && <div className="topicError">{topicError}</div>}
        <div className="topicFilters">
          <button className={topicStatus === 'active' ? 'active' : ''} onClick={() => setTopicStatus('active')}>Active</button>
          <button className={topicStatus === 'closed' ? 'active' : ''} onClick={() => setTopicStatus('closed')}>Closed</button>
          <button className={topicStatus === 'all' ? 'active' : ''} onClick={() => setTopicStatus('all')}>All</button>
        </div>
        <div className="topicList">
          {topics.map((topic) => (
            <button className={`topicRow ${activeTopic?.id === topic.id ? 'active' : ''}`} key={topic.id} onClick={() => setActiveTopic(topic)}>
              <b>{topic.title}</b>
              <small>{topic.status}</small>
            </button>
          ))}
          {!topics.length && <div className="topicEmpty">No topics</div>}
        </div>
      </section>
      <section className="panel chat">
        <div className="chatHead">
          <div><h3>{activeTopic?.title || 'Select topic'}</h3><small>{activeTopic?.status || 'No topic selected'}</small></div>
          <div className="chatHeadActions">
            {activeTopic && <button className="secondary" onClick={summarizeChat} disabled={chatInsightBusy}><Sparkles size={15} />{chatInsightBusy ? 'AI...' : 'AI Summary'}</button>}
            {activeTopic && <button className="secondary" onClick={() => toggleTopic(activeTopic)}>{activeTopic.status === 'closed' ? 'Reopen' : 'Close'}</button>}
          </div>
        </div>
        {chatInsight && (
          <div className={`aiInsight chatInsight ${chatInsight.error ? 'errorNotice' : ''}`}>
            <b>{chatInsight.error ? 'AI unavailable' : `AI insight (${chatInsight.provider})`}</b>
            <p>{chatInsight.error || chatInsight.summary}</p>
          </div>
        )}
        <div className="messages">
          {messages.map((message) => (
            <div className="msg" key={message.id}>
              <div className="msgMeta"><b>{message.user?.name || 'User'}</b><small>{message.created_at}</small></div>
              <p>{message.body}</p>
            </div>
          ))}
        </div>
        <div className="composer">
          <input disabled={!activeTopic || activeTopic.status === 'closed'} value={body} onChange={(event) => setBody(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') send(); }} placeholder={activeTopic?.status === 'closed' ? 'Topic closed' : 'Type message...'} />
          <button disabled={!activeTopic || activeTopic.status === 'closed'} onClick={send}><Send size={16} /></button>
        </div>
      </section>
    </section>
  );
}

function UsersPage() {
  const [users, setUsers] = useState([]);
  const [form, setForm] = useState({ name: '', email: '', role: 'member', password: 'password123' });

  useEffect(() => {
    api.get('/users').then((response) => setUsers(response.data)).catch(() => {});
  }, []);

  async function create() {
    const { data } = await api.post('/users', form);
    setUsers([data, ...users]);
  }

  return (
    <section className="panel wide">
      <div className="panelHead"><h3>User Access</h3></div>
      <div className="userForm">
        <input placeholder="Name" onChange={(event) => setForm({ ...form, name: event.target.value })} />
        <input placeholder="Email" onChange={(event) => setForm({ ...form, email: event.target.value })} />
        <select onChange={(event) => setForm({ ...form, role: event.target.value })}><option>member</option><option>admin</option><option>super_admin</option></select>
        <button onClick={create}>Create User</button>
      </div>
      <div className="list">{users.map((user) => <div className="row" key={user.id}><b>{user.name}</b><small>{user.email} - {user.role}</small></div>)}</div>
    </section>
  );
}

function App() {
  const auth = useAuth();
  if (!auth.user) {
    return <BrowserRouter><Routes><Route path="*" element={<Login auth={auth} />} /></Routes></BrowserRouter>;
  }

  return (
    <BrowserRouter>
      <Layout auth={auth}>
        <Routes>
          <Route path="/" element={<Dashboard />} />
          <Route path="/documents" element={<Documents />} />
          <Route path="/chat" element={<Chat />} />
          <Route path="/users" element={<UsersPage />} />
          <Route path="*" element={<Navigate to="/" />} />
        </Routes>
      </Layout>
    </BrowserRouter>
  );
}

createRoot(document.getElementById('root')).render(<App />);

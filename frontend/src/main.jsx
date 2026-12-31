import React, { useState, useEffect, useCallback } from 'react'
import { createRoot } from 'react-dom/client'
import { Package, Boxes, LayoutDashboard, ClipboardList, Truck, AlertTriangle, History, FileBarChart, LogOut, Menu, X, ChevronRight, ArrowUpRight, Search, RefreshCw, CheckCircle2, CircleAlert, Clock3, MapPin, ScanLine, Plus, Download, FileText, ShieldCheck, ArrowLeft, UserRound, LockKeyhole, ChevronDown, CircleDot } from 'lucide-react'
import { api, apiUrl, operationKey } from './api'
import './styles.css'

const labels = {
  EN_TRANSITO:'En tránsito', EN_REVISION:'En revisión', DEVUELTA:'Devuelta', CONFIRMADA:'Confirmada',
  CERRADA:'Cerrada', CERRADA_OBSERVACION:'Con observación', RECIBIDO_AGENCIA:'Recibido en agencia',
  DISPONIBLE:'Disponible', INCOMPLETO:'Incompleto', ABIERTA:'Abierta', RESUELTA:'Resuelta',
  PROPUESTA:'Propuesta', REENVIO:'Reenvío', DEVOLUCION:'Devolución', CONFIRMACION:'Confirmación',
  PROPUESTO:'Propuesto', FALTANTE:'Faltante', OPERADOR:'Operador', SUPERVISOR:'Supervisor', AUDITOR:'Auditor',
}
const fmt = x => labels[x] || x || '—'
const tone = x => ['CONFIRMADA','DISPONIBLE','CERRADA','RECIBIDO_AGENCIA'].includes(x) ? 'green' : ['DEVUELTA','FALTANTE','ABIERTA','INCOMPLETO','CERRADA_OBSERVACION'].includes(x) ? 'orange' : ['EN_REVISION','EN_TRANSITO'].includes(x) ? 'blue' : 'neutral'
const nav = [
  { id:'inicio', label:'Resumen', icon:LayoutDashboard },
  { id:'solicitudes', label:'Solicitudes', icon:ClipboardList },
  { id:'sacas', label:'Sacas y manifiestos', icon:Boxes },
  { id:'envios', label:'Envíos', icon:Truck },
  { id:'incidencias', label:'Incidencias', icon:AlertTriangle },
  { id:'auditoria', label:'Auditoría', icon:FileBarChart, roles:['AUDITOR','SUPERVISOR'] },
]
function Badge({value}) { return <span className={'badge '+tone(value)}><i/>{fmt(value)}</span> }
function Empty({text='No hay registros para mostrar.'}) { return <div className="empty"><Package size={30}/><p>{text}</p></div> }
function Alert({message, type='error'}) { return message ? <div className={'alert '+type}>{type==='success'?<CheckCircle2 size={19}/>:<CircleAlert size={19}/>}<span>{message}</span></div> : null }
function Spinner(){ return <div className="loading"><span className="spin"/> Cargando datos…</div> }
function Button({children,icon:Icon,variant='primary',...rest}){return <button className={'btn '+variant} {...rest}>{Icon&&<Icon size={16}/>} {children}</button>}
function PageHeader({title,description,children}){return <div className="page-head"><div><h1>{title}</h1><p>{description}</p></div><div className="actions">{children}</div></div>}
function Table({columns,rows,onRow}) {
  return rows?.length ? <div className="table-scroll"><table><thead><tr>{columns.map(c=><th key={c.key}>{c.label}</th>)}{onRow&&<th aria-label="Detalle"></th>}</tr></thead><tbody>
    {rows.map((r,i)=><tr key={r.id??r.evento_id??i}>{columns.map(c=><td key={c.key}>{c.render?c.render(r):r[c.key]??'—'}</td>)}{onRow&&<td><button className="icon-btn" onClick={()=>onRow(r)} aria-label={'Ver detalle '+r.id}><ChevronRight size={17}/></button></td>}</tr>)}
  </tbody></table></div> : <Empty/>
}
function useData(route, params, refresh=0) {
  const [state,setState]=useState({data:null,error:'',loading:true})
  const key=JSON.stringify(params||{})
  useEffect(()=>{
    const ctrl=new AbortController()
    setState(s=>({...s,loading:true,error:''}))
    api(route,{params:JSON.parse(key),signal:ctrl.signal}).then(data=>setState({data,error:'',loading:false})).catch(e=>{if(e.name!=='AbortError')setState({data:null,error:e.message,loading:false})})
    return ()=>ctrl.abort()
  },[route,key,refresh])
  return state
}
function Login({onLogin,initialError}) {
  const [cuenta,setCuenta]=useState(''),[password,setPassword]=useState(''),[busy,setBusy]=useState(false),[error,setError]=useState(initialError||'')
  async function submit(e){e.preventDefault();setBusy(true);setError('');try{const data=await api('/login',{method:'POST',body:{cuenta,password}});onLogin(data.usuario)}catch(e){setError(e.message)}finally{setBusy(false)}}
  return <main className="login-layout">
    <section className="login-brand"><Brand light/><div className="login-art"><div className="art-ring r1"/><div className="art-ring r2"/><div className="art-ring r3"/><div className="art-box"><Package size={78} strokeWidth={1.2}/><div className="art-scan"><ScanLine size={28}/></div></div><div className="art-chip a"><ShieldCheck size={18}/> Recepción segura</div><div className="art-chip b"><CheckCircle2 size={18}/> Manifiesto verificado</div></div><div><h2>Control de recepción<br/>en una sola plataforma.</h2><p>Consulta sacas, valida paquetes y supervisa las operaciones de tu sede.</p></div><small>Proyecto académico · IESTP Benjamín Franklin</small></section>
    <section className="login-main"><div className="login-card"><div className="login-icon"><LockKeyhole size={25}/></div><h1>Iniciar sesión</h1><p>Ingresa con tu cuenta local de la agencia.</p><Alert message={error}/><form onSubmit={submit}><label>Cuenta<div className="input-wrap"><UserRound size={18}/><input autoComplete="username" autoFocus required value={cuenta} onChange={e=>setCuenta(e.target.value)} placeholder="Nombre de usuario"/></div></label><label>Contraseña<div className="input-wrap"><LockKeyhole size={18}/><input autoComplete="current-password" type="password" required value={password} onChange={e=>setPassword(e.target.value)} placeholder="Tu contraseña"/></div></label><Button disabled={busy} type="submit">{busy?'Ingresando…':'Ingresar al sistema'} <ArrowUpRight size={17}/></Button></form><div className="login-foot"><ShieldCheck size={16}/> Acceso restringido a cuentas autorizadas</div></div></section>
  </main>
}
function Brand({light=false}) { return <div className={'brand '+(light?'light':'')}><div className="brand-mark"><Package size={25} strokeWidth={2.5}/></div><div><strong>olva<span> recepción</span></strong><small>GESTIÓN DE DESTINO</small></div></div> }
function App(){
  const [user,setUser]=useState(null),[boot,setBoot]=useState(true),[error,setError]=useState(''),[page,setPage]=useState('inicio'),[detail,setDetail]=useState(null),[refresh,setRefresh]=useState(0),[sidebar,setSidebar]=useState(false),[notice,setNotice]=useState('')
  const reload=useCallback(()=>setRefresh(n=>n+1),[])
  useEffect(()=>{api('/session').then(d=>setUser(d.usuario)).catch(e=>setError(e.message)).finally(()=>setBoot(false))},[])
  function navigate(p){setPage(p);setDetail(null);setSidebar(false);setNotice('')}
  async function logout(){try{await api('/logout',{method:'POST',body:{}});setUser(null);setPage('inicio');setDetail(null);setError('')}catch(e){setNotice(e.message)}}
  function open(row){setPage('solicitudes');setDetail(row.id);setSidebar(false);setNotice('')}
  if(boot)return <div className="boot"><Brand/><Spinner/></div>
  if(!user)return <Login initialError={error} onLogin={setUser}/>
  const title=nav.find(x=>x.id===page)?.label||'Resumen'
  return <div className="app">
    {sidebar&&<div className="backdrop" onClick={()=>setSidebar(false)}/>}
    <aside className={'sidebar '+(sidebar?'open':'')}><Brand/><div className="workspace-label"><MapPin size={17}/><div><small>AGENCIA ACTUAL</small><b>Sede {user.sede}</b></div></div><div className="nav-title">OPERACIONES</div>
      <nav>{nav.filter(x=>!x.roles||x.roles.includes(user.rol)).map(({id,label,icon:Icon})=><button key={id} onClick={()=>navigate(id)} className={page===id?'active':''}><Icon size={19}/><span>{label}</span>{page===id&&<span className="nav-dot"/>}</button>)}</nav><div className="sidebar-footer"><span className="online-dot"/> <div><strong>Entorno local</strong><small>Simulación académica</small></div></div>
    </aside>
    <div className="main"><header className="topbar"><div className="breadcrumb"><button className="icon-btn hamburger" onClick={()=>setSidebar(!sidebar)} aria-label="Abrir menú"><Menu/></button><span>Operaciones</span><ChevronRight size={15}/><strong>{title}</strong>{detail&&<><ChevronRight size={15}/><strong>#{detail}</strong></>}</div><div className="header-user"><span className="header-role">{fmt(user.rol)}</span><div className="avatar">{user.nombre.split(' ').map(n=>n[0]).slice(0,2).join('')}</div><div className="user-text"><strong>{user.nombre}</strong><small>{user.cuenta}</small></div><button title="Cerrar sesión" aria-label="Cerrar sesión" className="icon-btn" onClick={logout}><LogOut size={19}/></button></div></header>
      <main className="content"><Alert message={notice}/>{page==='inicio'&&<Dashboard user={user} refresh={refresh} open={open} navigate={navigate} reload={reload}/>}
      {page==='solicitudes'&&(detail?<Detail id={detail} user={user} onBack={()=>setDetail(null)} refresh={refresh} reload={reload}/>:<Solicitudes user={user} refresh={refresh} open={open} reload={reload}/>)}
      {page==='sacas'&&<Sacas user={user} refresh={refresh} open={open} reload={reload}/>}
      {page==='envios'&&<Envios refresh={refresh} reload={reload}/>}
      {page==='incidencias'&&<Incidencias refresh={refresh} reload={reload} open={open}/>}
      {page==='auditoria'&&<Auditoria user={user} refresh={refresh}/>}</main>
      <footer className="footer"><span>Olva Recepción · Sistema académico</span><span>IESTP Benjamín Franklin</span></footer>
    </div>
  </div>
}
const solCols=[
  {key:'id',label:'Solicitud',render:r=><strong className="mono">#{r.id}</strong>},
  {key:'saca_id',label:'Saca',render:r=><span className="code-chip"><Package size={13}/>{r.saca_id}</span>},
  {key:'autor',label:'Autor'},{key:'version_actual',label:'Versión',render:r=><span className="version">v{r.version_actual}</span>},
  {key:'estado',label:'Estado',render:r=><Badge value={r.estado}/>},{key:'creada_en',label:'Registrada'}
]
function Dashboard({user,refresh,open,navigate,reload}){
  const s=useData('/solicitudes',{},refresh),e=useData('/envios',{},refresh),i=useData('/incidencias',{},refresh),sa=useData('/sacas',{},refresh)
  const solicitudes=s.data?.items||[],envios=e.data?.items||[],incidencias=i.data?.items||[],sacas=sa.data?.items||[]
  const metrics=[['En revisión',solicitudes.filter(x=>x.estado==='EN_REVISION').length,ClipboardList,'blue','solicitudes'],['Sacas en tránsito',sacas.filter(x=>x.estado==='EN_TRANSITO').length,Boxes,'yellow','sacas'],['Envíos disponibles',envios.filter(x=>x.estado==='DISPONIBLE').length,Truck,'green','envios'],['Incidencias abiertas',incidencias.filter(x=>x.estado==='ABIERTA').length,AlertTriangle,'orange','incidencias']]
  return <><PageHeader title={'Hola, '+user.nombre.split(' ')[0]} description={'Estado de las operaciones · Sede '+user.sede}><Button icon={RefreshCw} variant="secondary" onClick={reload}>Actualizar</Button></PageHeader>
    <div className="welcome"><div><span className="welcome-label"><CircleDot size={13}/> RECEPCIÓN EN DESTINO</span><h2>Gestiona la llegada de paquetes</h2><p>Revisa manifiestos, registra recepciones y consulta el seguimiento de cada envío.</p><Button icon={ArrowUpRight} onClick={()=>navigate('solicitudes')}>Ver solicitudes</Button></div><div className="welcome-visual"><div className="welcome-orbit"/><Package size={88} strokeWidth={1.1}/><div className="welcome-check"><CheckCircle2 size={35}/></div></div></div>
    <Alert message={s.error||e.error||i.error||sa.error}/>
    <div className="metrics">{metrics.map(([label,n,Icon,color,target])=><button key={label} className="metric" onClick={()=>navigate(target)}><div className={'metric-icon '+color}><Icon size={22}/></div><small>{label}</small><strong>{s.loading||e.loading||i.loading||sa.loading?'—':n}</strong><ArrowUpRight className="metric-arrow" size={16}/></button>)}</div>
    <section className="panel"><div className="panel-heading"><div><h2>Solicitudes recientes</h2><p>Últimas propuestas de recepción de la sede</p></div><button className="text-button" onClick={()=>navigate('solicitudes')}>Ver todas <ChevronRight size={17}/></button></div>{s.loading?<Spinner/>:<Table columns={solCols} rows={solicitudes.slice(0,6)} onRow={open}/>}</section>
    <div className="dashboard-bottom"><section className="panel"><div className="panel-heading"><div><h2>Disponibilidad de envíos</h2><p>Recepciones frente a paquetes esperados</p></div></div>{e.loading?<Spinner/>:envios.length?envios.map(r=><div className="progress-row" key={r.id}><div><strong>{r.id}</strong><Badge value={r.estado}/></div><div className="progress-track"><span style={{width:((Number(r.recibidos)/Math.max(1,Number(r.paquetes)))*100)+'%'}}/></div><small>{r.recibidos} de {r.paquetes} paquetes</small></div>):<Empty/>}</section><section className="panel flow-panel"><h2>Proceso de recepción</h2>{[[ScanLine,'Escanear manifiesto'],[ClipboardList,'Enviar a revisión'],[ShieldCheck,'Confirmar o devolver'],[CheckCircle2,'Actualizar disponibilidad']].map(([Icon,label],idx)=><div className="flow-step" key={label}><span><Icon size={19}/></span><b>{label}</b>{idx<3&&<i/>}</div>)}</section></div>
  </>
}
function Solicitudes({user,refresh,open,reload}){
  const st=useData('/solicitudes',{},refresh),[search,setSearch]=useState(''),[filter,setFilter]=useState(''),[newModal,setNewModal]=useState(false)
  const rows=(st.data?.items||[]).filter(r=>(!filter||r.estado===filter)&&Object.values(r).join(' ').toLowerCase().includes(search.toLowerCase()))
  return <><PageHeader title="Solicitudes de recepción" description="Registra y supervisa propuestas de recepción de sacas."><Button icon={RefreshCw} variant="secondary" onClick={reload}>Actualizar</Button>{user.rol!=='AUDITOR'&&<Button icon={Plus} onClick={()=>setNewModal(true)}>Nueva solicitud</Button>}</PageHeader>
    <Alert message={st.error}/><section className="panel"><div className="filters"><div className="search"><Search size={18}/><input value={search} onChange={e=>setSearch(e.target.value)} placeholder="Buscar solicitud, saca o autor"/></div><select aria-label="Filtrar estado" value={filter} onChange={e=>setFilter(e.target.value)}><option value="">Todos los estados</option>{['EN_REVISION','DEVUELTA','CONFIRMADA'].map(v=><option key={v} value={v}>{fmt(v)}</option>)}</select></div>{st.loading?<Spinner/>:<Table columns={solCols} rows={rows} onRow={open}/>}<div className="table-footer">{rows.length} solicitud(es)</div></section>
    {newModal&&<NewModal onClose={()=>setNewModal(false)} refresh={refresh} onCreated={id=>{setNewModal(false);reload();open({id})}}/>}</>
}
function Overlay({title,onClose,children}){return <div className="modal-shade" onClick={onClose}><section className="modal" role="dialog" aria-modal="true" aria-label={title} onClick={e=>e.stopPropagation()}><div className="modal-heading"><h2>{title}</h2><button className="icon-btn" onClick={onClose} aria-label="Cerrar"><X/></button></div>{children}</section></div>}
function ScanPicker({manifest,selected,onChange,disabled=false}){
  const [scan,setScan]=useState(''),[warn,setWarn]=useState('')
  function add(){let id=scan.trim().toUpperCase();if(!id)return;if(!manifest.some(p=>p.id===id)){setWarn('El paquete '+id+' no pertenece al manifiesto.');return}if(selected.includes(id)){setWarn('El paquete '+id+' ya fue escaneado.');return}onChange([...selected,id]);setScan('');setWarn('')}
  return <><div className="scan-input"><ScanLine size={19}/><input disabled={disabled} placeholder="Escanear código o escribir P1" value={scan} onChange={e=>{setScan(e.target.value);setWarn('')}} onKeyDown={e=>{if(e.key==='Enter'){e.preventDefault();add()}}}/><Button disabled={disabled} type="button" variant="secondary" onClick={add}>Agregar</Button></div><Alert message={warn}/><div className="scan-options">{manifest.map(p=><label className={'scan-row '+(selected.includes(p.id)?'checked':'')} key={p.id}><input type="checkbox" disabled={disabled} checked={selected.includes(p.id)} onChange={e=>onChange(e.target.checked?[...selected,p.id]:selected.filter(x=>x!==p.id))}/><Package size={19}/><div><strong>{p.id}</strong><small>Envío {p.envio_id}</small></div><span>{selected.includes(p.id)?'Presente':'Ausente'}</span></label>)}</div><p className="muted">{selected.length} de {manifest.length} paquetes presentes</p></>
}
function NewModal({onClose,refresh,onCreated}){
  const sa=useData('/sacas',{},refresh),[saca,setSaca]=useState(''),[manifest,setManifest]=useState([]),[scans,setScans]=useState([]),[err,setErr]=useState(''),[busy,setBusy]=useState(false)
  useEffect(()=>{let live=true;setManifest([]);setScans([]);if(saca)api('/sacas/'+saca).then(d=>{if(live)setManifest(d.manifiesto)}).catch(e=>{if(live)setErr(e.message)});return()=>{live=false}},[saca])
  async function submit(){setBusy(true);setErr('');try{const escaneos=[...scans].sort(), keyId='olva-new-'+saca+'-'+escaneos.join(','); let clave; try{clave=sessionStorage.getItem(keyId)||operationKey();sessionStorage.setItem(keyId,clave)}catch{clave=operationKey()} let d=await api('/solicitudes',{method:'POST',body:{saca_id:saca,escaneos,clave}});onCreated(d.solicitud_id)}catch(e){setErr(e.message)}finally{setBusy(false)}}
  const available=(sa.data?.items||[]).filter(x=>x.estado==='EN_TRANSITO'&&!x.solicitud_id)
  return <Overlay title="Nueva propuesta de recepción" onClose={()=>!busy&&onClose()}><div className="modal-body"><Alert message={err||sa.error}/><label>Saca<select value={saca} onChange={e=>{setSaca(e.target.value);setErr('')}}><option value="">Seleccionar saca</option>{available.map(s=><option key={s.id} value={s.id}>{s.id} · {s.paquetes} paquetes</option>)}</select></label>{!sa.loading&&!available.length&&<Empty text="No hay sacas disponibles sin solicitud."/>}{saca&&<ScanPicker manifest={manifest} selected={scans} onChange={setScans} disabled={busy}/>}</div><div className="modal-actions"><Button variant="secondary" onClick={onClose} disabled={busy}>Cancelar</Button><Button disabled={!saca||!scans.length||busy} onClick={submit} icon={ClipboardList}>{busy?'Enviando…':'Enviar a revisión'}</Button></div></Overlay>
}
function Detail({id,user,onBack,refresh,reload}){
  const st=useData('/solicitudes/'+id,{},refresh),[scans,setScans]=useState([]),[error,setError]=useState(''),[success,setSuccess]=useState(''),[busy,setBusy]=useState(false),[modal,setModal]=useState(''),[motivo,setMotivo]=useState(''),[tab,setTab]=useState('resumen')
  useEffect(()=>{if(st.data)setScans(st.data.escaneos||[])},[st.data])
  async function action(type, payload){
    const s=st.data.solicitud;const keyId='olva-op-'+user.id+'-'+id+'-'+s.version_actual+'-'+type+'-'+JSON.stringify(payload)
    let clave;try{clave=sessionStorage.getItem(keyId)||operationKey();sessionStorage.setItem(keyId,clave)}catch{clave=operationKey()}
    setBusy(true);setError('');setSuccess('')
    try{let d=await api('/solicitudes/'+id+'/'+type,{method:'POST',body:{version:Number(s.version_actual),clave,...payload}});setModal('');setSuccess('Operación registrada correctamente · versión '+d.version+'.');reload()}catch(e){setError(e.message)}finally{setBusy(false)}
  }
  if(st.loading&&!st.data)return <Spinner/>
  if(st.error||!st.data)return <><Button variant="secondary" icon={ArrowLeft} onClick={onBack}>Volver</Button><Alert message={st.error||'Solicitud no encontrada'}/></>
  const {solicitud:s,saca,original,manifiesto,historial,escaneos}=st.data,last=historial.at(-1),result=historial.findLast(v=>v.accion==='CONFIRMACION')?.resultado
  const canConfirm=user.rol==='SUPERVISOR'&&Number(s.autor_id)!==user.id&&s.estado==='EN_REVISION'
  const canResend=user.id===Number(s.autor_id)&&s.estado==='DEVUELTA'&&user.rol!=='AUDITOR'
  const showConfirm=()=>{setError('');setModal('confirmar')}
  return <><button className="back-button" onClick={onBack}><ArrowLeft size={17}/> Solicitudes</button>
    <PageHeader title={'Solicitud #'+id} description={'Saca '+s.saca_id+' · Sede '+user.sede+' · Versión '+s.version_actual}><Badge value={s.estado}/><Button variant="secondary" icon={RefreshCw} onClick={reload}>Actualizar</Button></PageHeader>
    <Alert message={success} type="success"/><Alert message={error}/>
    <div className="detail-grid"><section className="panel summary-panel"><div className="panel-heading"><h2>Estado de recepción</h2><span className="version">v{s.version_actual}</span></div><div className="summary-stat"><span>Manifiesto</span><strong>{original.length}</strong></div><div className="summary-stat"><span>Presentes en propuesta</span><strong>{escaneos.length}</strong></div><div className="summary-stat"><span>Faltantes</span><strong className="text-orange">{original.length-escaneos.length}</strong></div><div className="summary-stat"><span>Estado de saca</span><Badge value={saca.estado}/></div></section>
    <section className="panel decision-panel"><div className="panel-heading"><h2>Decisión</h2><ShieldCheck size={21}/></div>{result?<><Alert type="success" message={'Confirmada · '+result.recepciones+' recepciones y '+result.incidencias+' incidencias.'}/><div className="decision-envios">{Object.entries(result.envios).map(([e,v])=><div key={e}><strong>Envío {e}</strong><Badge value={v}/></div>)}</div></>:s.estado==='DEVUELTA'?<><Badge value={s.estado}/><p><strong>Motivo:</strong> {last.motivo}</p><p className="muted">La saca permanece en tránsito hasta una confirmación válida.</p></>:<><Badge value={s.estado}/><p>La propuesta espera la confirmación de otro usuario supervisor de esta sede.</p></>}{canConfirm&&<div className="decision-actions"><Button icon={CheckCircle2} onClick={showConfirm} disabled={busy}>Confirmar</Button><Button variant="secondary" onClick={()=>{setMotivo('');setModal('devolver');setError('')}} disabled={busy}>Devolver</Button></div>}</section></div>
    <section className="panel"><div className="tabs">{[['resumen','Manifiesto y propuesta',Package],['historial','Historial de versiones',History]].map(([k,label,Icon])=><button key={k} className={tab===k?'selected':''} onClick={()=>setTab(k)}><Icon size={17}/>{label}</button>)}</div>
    {tab==='resumen'? <><div className="panel-heading"><div><h2>Datos originales y recepción</h2><p>Comparación por paquete con la última versión y el estado vigente.</p></div></div><Table rows={original.map(p=>({...p,id:p.paquete_id,vigente:manifiesto.find(x=>x.id===p.paquete_id)?.estado,actual:last.detalles.find(x=>x.paquete_id===p.paquete_id)}))} columns={[{key:'paquete_id',label:'Paquete',render:r=><strong className="mono">{r.paquete_id}</strong>},{key:'envio_id',label:'Envío'},{key:'estado_original',label:'Estado original',render:r=><Badge value={r.estado_original}/>},{key:'actual',label:'Propuesta',render:r=><span className={'check-text '+(r.actual?.presente?'present':'missing')}>{r.actual?.presente?<CheckCircle2 size={16}/>:<CircleAlert size={16}/>} {r.actual?.presente?'Presente':'Ausente'}</span>},{key:'vigente',label:'Estado vigente',render:r=><Badge value={r.vigente}/>},{key:'resultado',label:'Resultado',render:r=><Badge value={r.actual?.resultado}/>}]}/>
    {canResend&&<div className="correction"><h2>Corregir y reenviar</h2><ScanPicker manifest={manifiesto} selected={scans} onChange={setScans} disabled={busy}/><Button disabled={!scans.length||busy} onClick={()=>action('reenviar',{escaneos:[...scans].sort()})} icon={ClipboardList}>Reenviar a revisión</Button></div>}</>:
    <div className="timeline">{historial.map(v=><article key={v.id} className="timeline-item"><div className="timeline-node"><History size={17}/></div><div><div className="timeline-title"><strong>Versión {v.numero}</strong><Badge value={v.accion}/><span>{v.fecha}</span></div><p>{v.actor} · {v.cuenta}{v.motivo?' · '+v.motivo:''}</p><div className="history-details">{v.detalles.map(p=><span key={p.paquete_id} className={'history-tag '+(p.presente?'present':'missing')}>{p.paquete_id} · {p.presente?'Presente':'Ausente'} · {fmt(p.resultado)}</span>)}</div>{v.resultado&&<p>{v.resultado.resumen_envios} · {fmt(v.resultado.saca_estado)}</p>}</div></article>)}</div>}
    </section>
    {modal&&<Overlay title={modal==='confirmar'?'Confirmar recepción':'Devolver propuesta'} onClose={()=>!busy&&setModal('')}><div className="modal-body"><Alert message={error}/>{modal==='confirmar'?<><p>Se registrarán <strong>{escaneos.length} recepciones</strong> y <strong>{original.length-escaneos.length} incidencias</strong>. La confirmación recalcula los envíos con los datos vigentes. No se realizará una entrega al cliente.</p><div className="manifest-mini">{original.map(p=><div key={p.paquete_id}><b>{p.paquete_id}</b><Badge value={escaneos.includes(p.paquete_id)?'RECIBIDO_AGENCIA':'FALTANTE'}/></div>)}</div></>:<label>Motivo de devolución<textarea rows="4" maxLength={500} value={motivo} onChange={e=>setMotivo(e.target.value)} placeholder="Explica qué debe corregirse…"/></label>}</div><div className="modal-actions"><Button disabled={busy} variant="secondary" onClick={()=>setModal('')}>Cancelar</Button><Button disabled={busy||(modal==='devolver'&&!motivo.trim())} onClick={()=>action(modal,modal==='confirmar'?{escaneos:[...escaneos].sort()}:{motivo:motivo.trim()})}>{busy?'Procesando…':modal==='confirmar'?'Confirmar recepción':'Registrar devolución'}</Button></div></Overlay>}
  </>
}
function Sacas({refresh,reload,open}){
  const state=useData('/sacas',{},refresh),[selected,setSelected]=useState(null),[detail,setDetail]=useState(null),[err,setErr]=useState('')
  async function show(row){setSelected(row);setDetail(null);setErr('');try{setDetail(await api('/sacas/'+row.id))}catch(e){setErr(e.message)}}
  return <><PageHeader title="Sacas y manifiestos" description="Consulta el contenido original y el estado actual de cada saca."><Button variant="secondary" icon={RefreshCw} onClick={reload}>Actualizar</Button></PageHeader><Alert message={state.error}/><section className="panel"><Table rows={state.data?.items||[]} onRow={show} columns={[{key:'id',label:'Saca',render:r=><strong className="mono">{r.id}</strong>},{key:'paquetes',label:'Paquetes'},{key:'estado',label:'Estado',render:r=><Badge value={r.estado}/>},{key:'cerrada_en',label:'Cierre'},{key:'solicitud_id',label:'Solicitud',render:r=>r.solicitud_id?<button className="text-button" onClick={()=>open({id:r.solicitud_id})}>#{r.solicitud_id}</button>:'Sin solicitud'}]}/></section>{selected&&<Overlay title={'Manifiesto de saca '+selected.id} onClose={()=>setSelected(null)}><div className="modal-body"><Alert message={err}/>{detail?<><Badge value={detail.saca.estado}/><Table rows={detail.manifiesto} columns={[{key:'id',label:'Paquete'},{key:'envio_id',label:'Envío'},{key:'estado',label:'Estado',render:r=><Badge value={r.estado}/>} ]}/></>:!err&&<Spinner/>}</div><div className="modal-actions"><Button variant="secondary" onClick={()=>setSelected(null)}>Cerrar</Button></div></Overlay>}</>
}
function Envios({refresh,reload}){
  const st=useData('/envios',{},refresh)
  return <><PageHeader title="Envíos" description="Disponibilidad en agencia según la totalidad de paquetes de cada envío."><Button icon={RefreshCw} variant="secondary" onClick={reload}>Actualizar</Button></PageHeader><Alert message={st.error}/><section className="panel">{st.loading?<Spinner/>:<Table rows={st.data?.items||[]} columns={[{key:'id',label:'Envío',render:r=><strong className="mono">{r.id}</strong>},{key:'paquetes',label:'Paquetes esperados'},{key:'recibidos',label:'Recibidos'},{key:'progreso',label:'Progreso',render:r=><div className="inline-progress"><div className="progress-track"><span style={{width:(Number(r.recibidos)/Math.max(1,Number(r.paquetes))*100)+'%'}}/></div><small>{Math.round(Number(r.recibidos)/Math.max(1,Number(r.paquetes))*100)}%</small></div>},{key:'estado',label:'Disponibilidad',render:r=><Badge value={r.estado}/>} ]}/>}</section></>
}
function Incidencias({refresh,reload,open}){
  const st=useData('/incidencias',{},refresh)
  return <><PageHeader title="Incidencias" description="Paquetes ausentes detectados durante la confirmación."><Button icon={RefreshCw} variant="secondary" onClick={reload}>Actualizar</Button></PageHeader><Alert message={st.error}/><section className="panel">{st.loading?<Spinner/>:<Table rows={st.data?.items||[]} columns={[{key:'id',label:'Incidencia',render:r=><strong className="mono">#{r.id}</strong>},{key:'paquete_id',label:'Paquete'},{key:'envio_id',label:'Envío'},{key:'saca_id',label:'Saca'},{key:'estado',label:'Estado',render:r=><Badge value={r.estado}/>},{key:'fecha',label:'Fecha'},{key:'solicitud_id',label:'Solicitud',render:r=><button className="text-button" onClick={()=>open({id:r.solicitud_id})}>#{r.solicitud_id}</button>}]}/>}</section></>
}
const localDay=()=>new Intl.DateTimeFormat('en-CA',{timeZone:'America/Lima',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date())
function Auditoria({user,refresh}){
  const today=localDay(),[desde,setDesde]=useState(today.slice(0,8)+'01'),[hasta,setHasta]=useState(today),[params,setParams]=useState({sede:user.sede_id,desde:today.slice(0,8)+'01',hasta:today}),[exportError,setExportError]=useState('')
  const st=useData('/auditoria',params,refresh),totals=st.data?.totales||{}
  async function download(){setExportError('');try{const response=await fetch(apiUrl('/auditoria',{...params,formato:'csv'}),{credentials:'same-origin'});if(!response.ok)throw new Error((await response.json()).error);const a=document.createElement('a');a.href=URL.createObjectURL(await response.blob());a.download='auditoria-recepcion.csv';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)}catch(e){setExportError(e.message)}}
  return <><PageHeader title="Auditoría de operaciones" description="Consulta versiones, decisiones y resultados por fecha de operación."><Button icon={FileText} variant="secondary" disabled={!st.data} onClick={()=>window.open(apiUrl('/auditoria',{...params,formato:'html'}),'_blank','noopener,noreferrer')}>Reporte HTML</Button><Button icon={Download} disabled={!st.data} onClick={download}>Exportar CSV</Button></PageHeader>
    <Alert message={st.error||exportError}/><section className="panel"><form className="audit-filters" onSubmit={e=>{e.preventDefault();setParams({sede:user.sede_id,desde,hasta})}}><label>Sede<input value={user.sede} readOnly/></label><label>Desde<input type="date" value={desde} onChange={e=>setDesde(e.target.value)} required/></label><label>Hasta<input type="date" min={desde} value={hasta} onChange={e=>setHasta(e.target.value)} required/></label><Button icon={Search} type="submit">Consultar</Button></form></section>
    <div className="audit-metrics">{[['eventos','Eventos'],['solicitudes','Solicitudes únicas'],['confirmaciones','Confirmaciones'],['recepciones','Recepciones'],['incidencias','Incidencias']].map(([k,l])=><div className="small-metric" key={k}><small>{l}</small><strong>{totals[k]??'—'}</strong></div>)}</div><section className="panel"><div className="panel-heading"><div><h2>Registro de operaciones</h2><p>{params.desde} — {params.hasta} · Sede {user.sede}</p></div></div>{st.loading?<Spinner/>:<Table rows={st.data?.filas||[]} columns={[{key:'evento_id',label:'Evento'},{key:'solicitud_id',label:'Solicitud'},{key:'sede',label:'Sede'},{key:'saca_id',label:'Saca'},{key:'version',label:'Versión'},{key:'accion',label:'Acción',render:r=><Badge value={r.accion}/>},{key:'actor',label:'Cuenta'},{key:'fecha',label:'Fecha'},{key:'motivo',label:'Motivo'},{key:'cierre',label:'Cierre',render:r=>r.cierre?<Badge value={r.cierre}/>:'—'},{key:'resultado_envios',label:'Resultado de envíos'},{key:'recepciones',label:'Recepciones'},{key:'incidencias',label:'Incidencias'}]}/>}</section>
  </>
}
createRoot(document.getElementById('root')).render(<App/>)

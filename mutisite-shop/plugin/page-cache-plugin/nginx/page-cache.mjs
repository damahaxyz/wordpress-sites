/* Official Nginx njs runtime: two small JSON reads per eligible HTML request.
 * No polling, timers, config generation, shell execution or reload permissions.
 */
import fs from 'fs';

const BASE = '/var/run/page-cache/state/';
function validHost(value) { return typeof value === 'string' && value.length <= 253 && /^[a-z0-9]+(?:[.-][a-z0-9]+)*$/.test(value); }
function validPath(value) {
    return typeof value === 'string' && value.length <= 2048 && /^\/[A-Za-z0-9_%~./-]*$/.test(value) && !value.split('/').some(p=>p==='.'||p==='..') && !/%(?![0-9a-fA-F]{2})/.test(value);
}
function validRoute(row) { return row && Number.isSafeInteger(row.site_id) && row.site_id > 0 && validHost(row.host) && validPath(row.path) && row.path.endsWith('/'); }
function validateState(row, route) {
    if (!row || row.version !== 1 || !validRoute(row) || row.site_id !== route.site_id || row.host !== route.host || row.path !== route.path || typeof row.enabled !== 'boolean' || typeof row.generation !== 'string' || !/^[a-f0-9]{32}$/.test(row.generation) || !Array.isArray(row.private_paths) || row.private_paths.length > 32) return false;
    return row.private_paths.every(p=>validPath(p)&&p.indexOf(route.path)===0);
}
function chooseRoute(routes, host, uri) {
    if (!Array.isArray(routes) || routes.length > 10000 || !routes.every(validRoute)) throw new Error('Invalid route registry');
    let selected = null; const seen = {};
    for (let i=0; i<routes.length; i++) {
        const route=routes[i];
        const key = route.host+'|'+route.path;
        if (seen[key]) throw new Error('Duplicate cache route');
        seen[key] = true;
        if (route.host === host && uri.toLowerCase().indexOf(route.path.toLowerCase()) === 0 && (!selected || route.path.length > selected.path.length)) selected = route;
    }
    return selected;
}
function readJson(file, limit) {
    const stat = fs.lstatSync(file);
    if (!stat.isFile() || stat.isSymbolicLink() || stat.size > limit) throw new Error('Invalid cache state file');
    return JSON.parse(fs.readFileSync(file, 'utf8'));
}
function resolve(r) {
    if (r.variables.pcp_request_state) return JSON.parse(r.variables.pcp_request_state);
    let result = {namespace:'', enabled:'0', private:'1'};
    try {
        if (process.env.PAGE_CACHE_ENABLED !== '1' || (r.method !== 'GET' && r.method !== 'HEAD') || r.variables.args || r.headersIn.Cookie || r.headersIn.Authorization) return result;
        const registry = readJson(BASE+'routes.json', 2*1024*1024);
        if (registry.version !== 1) throw new Error('Unsupported route registry');
        const uri = (r.variables.request_uri || '').split('?')[0];
        const route = chooseRoute(registry.routes, r.variables.host, uri);
        if (route) {
            const state = readJson(BASE+'site-'+route.site_id+'.json', 65536);
            if (!validateState(state, route)) throw new Error('Site state mismatch');
            const normalized = uri.toLowerCase();
            const privatePath = state.private_paths.some(path=>{const p=path.replace(/\/+$/,'').toLowerCase();return normalized===p || normalized.indexOf(p+'/')===0;});
            result = {namespace:state.site_id+'-'+state.generation, enabled:state.enabled?'1':'0', private:privatePath?'1':'0'};
        }
    } catch (error) {
        r.warn('page-cache runtime rejected state: '+error.message);
        // Failure never falls back to the root store or a previous cached version.
        result = {namespace:'', enabled:'0', private:'1'};
    }
    r.variables.pcp_request_state = JSON.stringify(result);
    return result;
}
function namespace(r) { return resolve(r).namespace; }
function enabled(r) { return resolve(r).enabled; }
function privatePath(r) { return resolve(r).private; }
export default {namespace, enabled, privatePath, validHost, validPath, validRoute, validateState, chooseRoute};

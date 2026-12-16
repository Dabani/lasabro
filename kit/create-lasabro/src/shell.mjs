/** Arguments for a child process started through the Windows shell (cmd.exe), which treats ^ & | < > % ( ) as syntax. */
export function quoteArg(arg, platform = process.platform) {
  const a = String(arg);
  if (platform !== 'win32') return a;
  return `"${a.replace(/"/g, '\\"')}"`;
}

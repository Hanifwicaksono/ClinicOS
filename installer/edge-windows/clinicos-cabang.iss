; Installer satu file PC cabang. Dibangun oleh make-release.ps1 -Installer; jangan dikompilasi langsung.
; Isinya install.ps1, paket pihak ketiga yang hash-nya sudah dicek, dan paket aplikasi; tidak ada yang diunduh saat pemasangan.
#ifndef CloudUrl
  #error Jalankan lewat make-release.ps1 -Installer -CloudUrl ...
#endif

[Setup]
AppId={{6B0E2C31-4C7B-4E57-9B5F-0C1A9D2E7F41}
AppName=ClinicOS Cabang
AppVersion={#AppVersion}
AppPublisher=ClinicOS
CreateAppDir=no
Uninstallable=no
DisableProgramGroupPage=yes
PrivilegesRequired=admin
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
OutputDir={#OutputDir}
OutputBaseFilename=ClinicOS-Cabang-Setup
Compression=lzma2/max
SolidCompression=yes
WizardStyle=modern
SetupLogging=yes

[Messages]
WelcomeLabel1=Pasang ClinicOS di PC cabang
WelcomeLabel2=PC ini akan menjadi PC cabang: staf cabang membuka ClinicOS lewat PC ini, dan pelayanan tetap jalan saat internet mati.%n%nPastikan PC tersambung ke internet dan selalu menyala selama jam praktik. Pemasangan butuh 5–15 menit.
FinishedHeadingLabel=ClinicOS sudah terpasang
FinishedLabelNoIcons=Browser membuka halaman "Hubungkan PC ini". Masuk dengan akun admin klinik, lalu pilih cabang PC ini.

[Tasks]
Name: "nameclinicos"; Description: "Ganti nama PC menjadi CLINICOS, supaya komputer lain bisa membuka http://clinicos (perlu restart)"; Flags: unchecked

[Files]
Source: "{#Payload}\*"; DestDir: "{tmp}\clinicos"; Flags: recursesubdirs ignoreversion

[Code]
procedure CurStepChanged(CurStep: TSetupStep);
var
  ResultCode: Integer;
  Params: String;
begin
  if CurStep <> ssPostInstall then
    Exit;

  Params := '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{tmp}\clinicos\install.ps1') + '"'
    + ' -AppZip "' + ExpandConstant('{tmp}\clinicos\clinicos-edge.zip') + '" -CloudUrl "{#CloudUrl}"';
  if WizardIsTaskSelected('nameclinicos') then
    Params := Params + ' -NameClinicos';

  WizardForm.StatusLabel.Caption := 'Memasang ClinicOS di PC ini. Jendela biru menampilkan langkahnya; jangan ditutup.';
  if not Exec(ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe'), Params, '', SW_SHOW, ewWaitUntilTerminated, ResultCode) or (ResultCode <> 0) then
  begin
    MsgBox('Pemasangan belum berhasil. Catatan lengkapnya ada di C:\ClinicOS\logs\install.log; kirim file itu ke tim ClinicOS. Menjalankan installer ini lagi aman.', mbError, MB_OK);
    Abort;
  end;
end;

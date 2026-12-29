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
WizardImageFile=assets\wizard.bmp
WizardSmallImageFile=assets\wizard-small.bmp
SetupIconFile=assets\clinicos.ico
SetupLogging=yes

[Messages]
; No Indonesian translation ships with Inno Setup, so the texts staff see are set here.
SetupWindowTitle=Pemasangan %1
ButtonBack=< &Kembali
ButtonNext=&Lanjut >
ButtonInstall=&Pasang
ButtonCancel=Batal
ButtonFinish=&Selesai
ExitSetupTitle=Batalkan pemasangan
ExitSetupMessage=Pemasangan belum selesai. Keluar sekarang? Installer ini bisa dijalankan lagi kapan saja.
ClickNext=Klik Lanjut untuk mulai, atau Batal untuk keluar.
WizardSelectTasks=Pilihan tambahan
SelectTasksDesc=Pilihan untuk PC ini
SelectTasksLabel2=Centang yang diinginkan, lalu klik Lanjut.
WizardReady=Siap memasang
ReadyLabel1=ClinicOS siap dipasang di PC ini.
ReadyLabel2a=Klik Pasang untuk mulai, atau Kembali untuk mengubah pilihan.
ReadyLabel2b=Klik Pasang untuk mulai.
ReadyMemoTasks=Pilihan tambahan:
WizardInstalling=Sedang memasang
InstallingLabel=Tunggu sampai selesai, biasanya 5–15 menit. PC jangan dimatikan.
StatusExtractFiles=Menyiapkan file...
ClickFinish=Klik Selesai untuk menutup installer.
WelcomeLabel1=Pasang ClinicOS di PC cabang
WelcomeLabel2=PC ini akan menjadi PC cabang: staf cabang membuka ClinicOS lewat PC ini, dan pelayanan tetap jalan saat internet mati.%n%nPastikan PC tersambung ke internet dan selalu menyala selama jam praktik. Pemasangan butuh 5–15 menit.
FinishedHeadingLabel=ClinicOS sudah terpasang
FinishedLabelNoIcons=Browser membuka halaman "Hubungkan PC ini". Masuk dengan akun admin klinik, lalu pilih cabang PC ini.

[Tasks]
Name: "nameclinicos"; Description: "Ganti nama PC menjadi CLINICOS, supaya komputer lain bisa membuka http://clinicos (perlu restart)"; Flags: unchecked

[Files]
Source: "{#Payload}\*"; DestDir: "{tmp}\clinicos"; Flags: recursesubdirs ignoreversion

[Code]
{ install.ps1 prints "==> [NN%] step" before each step; move the bar and show the step, and the latest output line below it. }
var
  FailReason: String;
  InstallFailed: Boolean;

procedure OnInstallOutput(const S: String; const Error, FirstLine: Boolean);
var
  Line: String;
  Close: Integer;
begin
  Log('install.ps1: ' + S);
  Line := Trim(S);
  if Line = '' then
    Exit;
  if Copy(Line, 1, 4) = '!!! ' then
  begin
    FailReason := Copy(Line, 5, Length(Line));
    Exit;
  end;
  Close := Pos('%]', Line);
  if (Copy(Line, 1, 5) = '==> [') and (Close > 0) then
  begin
    WizardForm.ProgressGauge.Position := StrToIntDef(Copy(Line, 6, Close - 6), WizardForm.ProgressGauge.Position);
    WizardForm.StatusLabel.Caption := Trim(Copy(Line, Close + 2, Length(Line))) + '...';
    WizardForm.FilenameLabel.Caption := '';
  end
  else
    WizardForm.FilenameLabel.Caption := Line;
end;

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

  WizardForm.ProgressGauge.Style := npbstNormal;
  WizardForm.ProgressGauge.Min := 0;
  WizardForm.ProgressGauge.Max := 100;
  WizardForm.ProgressGauge.Position := 0;
  WizardForm.StatusLabel.Caption := 'Memulai pemasangan...';
  WizardForm.FilenameLabel.Caption := '';
  if not ExecAndLogOutput(ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe'), Params, '', SW_HIDE, ewWaitUntilTerminated, ResultCode, @OnInstallOutput) or (ResultCode <> 0) then
  begin
    if FailReason = '' then
      FailReason := 'Penyebabnya belum diketahui.';
    FailReason := FailReason + #13#10#13#10 + 'Catatan lengkapnya ada di C:\ClinicOS\logs\install.log. Cara mengatasinya: docs.clinicos.my.id/troubleshooting/installer-gagal. Menjalankan installer ini lagi aman.';
    InstallFailed := True;
    WizardForm.StatusLabel.Caption := 'Pemasangan berhenti.';
    WizardForm.FilenameLabel.Caption := '';
    MsgBox('Pemasangan belum berhasil:' + #13#10#13#10 + FailReason, mbError, MB_OK);
    Exit;
  end;
  WizardForm.ProgressGauge.Position := 100;
  WizardForm.StatusLabel.Caption := 'Selesai.';
end;

{ Abort is ignored after files are installed, so a failed run still reaches the last page; say so there. }
procedure CurPageChanged(CurPageID: Integer);
begin
  if (CurPageID = wpFinished) and InstallFailed then
  begin
    WizardForm.FinishedHeadingLabel.Caption := 'Pemasangan belum berhasil';
    WizardForm.FinishedLabel.Caption := FailReason;
    WizardForm.FinishedLabel.AdjustHeight;
  end;
end;

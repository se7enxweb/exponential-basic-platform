<?php
// 
// $id: filedownload.php 6484 2001-08-17 13:36:01Z jhe $
//
// Created on: <10-Dec-2000 16:39:10 bf>
//
// This source file is part of Exponential Basic, publishing software.
//
// Copyright (C) 1999-2001 eZ Systems.  All rights reserved.
//
// This program is free software; you can redistribute it and/or
// modify it under the terms of the GNU General Public License
// as published by the Free Software Foundation; either version 2
// of the License, or (at your option) any later version.
//
// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA  02111-1307, US
//

// clear what might be in the output buffer
// ob_end_clean();

// include_once( "ezimagecatalogue/classes/ezimage.php" );
// include_once( "ezuser/classes/ezobjectpermission.php" );
// include_once( "ezuser/classes/ezuser.php" );

// Suppress PHP/xdebug error output — any warnings would corrupt binary file data
//ini_set( 'display_errors', '0' );
//if ( function_exists( 'xdebug_disable' ) ) xdebug_disable();

$ini = eZINI::instance( 'site.ini' );
$watermarkToggle = $ini->variable( "watermark", "watermarkEnabled" ) == "true" ? true : false;

$file = new eZImage( $imageID );
$originalFileName = $file->originalFileName();
$relFilePath = $file->filePath( true );  // relative: var/site/storage/ezimagecatalogue/phpXXX.png

// eZPBFile puts the site directory in front of a path; the plain PHP functions below need it too
global $GlobalSiteIni;
$siteRoot = $GlobalSiteIni->SiteDir;

//$user = eZUser::currentUser();
/*
if ( eZObjectPermission::hasPermission( $file->id(), "imagecatalogue_image", "r", $user ) == false )
{
    eZHTTPTool::header( "Location: /error/403/" );
    exit();
}
*/
// with a watermark configured only the marked picture is sent, never the original in its place
$filePath = $watermarkToggle ? (string)$file->watermarkPath( true ) : $relFilePath;

if ( $originalFileName == "" || $filePath == "" || !is_file( $siteRoot . $filePath ) )
{
    eZHTTPTool::header( "Location: /error/404" );
    eZExecution::setCleanExit();
    exit();
}

// the name comes from an upload: no line breaks, slashes or quotes in the header
$safeFilename = preg_replace( '/[\x00-\x1F\x7F"\\\\\/]/', '_', $originalFileName );

header( "Pragma: no-cache" );
header( "Expires: 0" );
header( "Cache-Control: no-store, no-cache, must-revalidate, max-age=0" );
header( "Content-Disposition: attachment; filename=\"" . $safeFilename . "\"; filename*=UTF-8''" . rawurlencode( $safeFilename ) );
header( "Content-Type: application/octet-stream" );
header( "Content-Length: " . eZPBFile::filesize( $filePath ) );
header( "Last-Modified: " . gmdate( 'D, d M Y H:i:s', filemtime( $siteRoot . $filePath ) ) . ' GMT' );

$fh = eZPBFile::fopen( $filePath, "rb" );
fpassthru( $fh );
fclose( $fh );
eZExecution::setCleanExit();
exit();

//$fh = eZPBFile::fopen( "../ezimagecatalogue/catalogue/$fileName", "rb" );
//fpassthru( $fh );
eZExecution::setCleanExit();
exit();

?>
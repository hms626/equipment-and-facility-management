<?php
// This script will fix the event.php file

$eventFile = 'event.php';
$content = file_get_contents($eventFile);

// 1. Remove Image column header
$content = str_replace('<th class="px-4 py-2">Image</th>', '', $content);

// 2. Remove the entire image TD block (lines 252-261 in the original)
$pattern = '/<td class="px-4 py-2">\s*<\?php\s*\$imgSrc.*?\?>\s*<\/td>/s';
$content = preg_replace($pattern, '', $content);

// 3. Update Grade Level dropdown with new structure
$oldGradeDropdown = '<select name="grade_level" id="grade_level" class="w-full border rounded-lg px-3 py-2">
              <option value="">-- Select --</option>
              <option value="K-12">K-12</option>
              <option value="TED">TED</option>
              <option value="All">All</option>
            </select>';

$newGradeDropdown = '<select name="grade_level" id="grade_level" class="w-full border rounded-lg px-3 py-2">
              <option value="">-- Select Program --</option>
              <optgroup label="TED Programs">
                <option value="BSIT">BSIT</option>
                <option value="BSBA">BSBA</option>
                <option value="BMMA">BMMA</option>
              </optgroup>
              <optgroup label="SHS Tracks">
                <option value="STEM">STEM</option>
                <option value="ABM">ABM</option>
                <option value="HUMSS">HUMSS</option>
                <option value="ICT">ICT</option>
                <option value="GAS">GAS</option>
              </optgroup>
              <optgroup label="Junior High School">
                <option value="Grade 7">Grade 7</option>
                <option value="Grade 8">Grade 8</option>
                <option value="Grade 9">Grade 9</option>
                <option value="Grade 10">Grade 10</option>
              </optgroup>
              <optgroup label="Elementary">
                <option value="Grade 1">Grade 1</option>
                <option value="Grade 2">Grade 2</option>
                <option value="Grade 3">Grade 3</option>
                <option value="Grade 4">Grade 4</option>
                <option value="Grade 5">Grade 5</option>
                <option value="Grade 6">Grade 6</option>
              </optgroup>
              <optgroup label="Kindergarten">
                <option value="Kindergarten">Kindergarten</option>
              </optgroup>
              <option value="All">All Levels</option>
            </select>';

$content = str_replace($oldGradeDropdown, $newGradeDropdown, $content);

// 4. Also update the filter dropdown in the table header
$oldFilterDropdown = '<option value="">All levels</option>
        <option value="K-12">K-12</option>
        <option value="TED">TED</option>
        <option value="All">All</option>';

$newFilterDropdown = '<option value="">All levels</option>
        <option value="BSIT">BSIT</option>
        <option value="BSBA">BSBA</option>
        <option value="BMMA">BMMA</option>
        <option value="STEM">STEM</option>
        <option value="ABM">ABM</option>
        <option value="HUMSS">HUMSS</option>
        <option value="ICT">ICT</option>
        <option value="GAS">GAS</option>
        <option value="Grade 7">Grade 7</option>
        <option value="Grade 8">Grade 8</option>
        <option value="Grade 9">Grade 9</option>
        <option value="Grade 10">Grade 10</option>
        <option value="Elementary">Elementary</option>
        <option value="Kindergarten">Kindergarten</option>
        <option value="All">All Levels</option>';

$content = str_replace($oldFilterDropdown, $newFilterDropdown, $content);

// Save the modified content
file_put_contents($eventFile, $content);

echo "Event page has been fixed successfully!\n";
echo "- Image column removed\n";
echo "- Grade level dropdowns updated\n";
?>

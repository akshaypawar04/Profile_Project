package com.Profile.repository;

import java.util.List;

import org.springframework.data.jpa.repository.JpaRepository;

import com.Profile.entity.Profile;

public interface ProfileRepository extends JpaRepository<Profile, Long> {

    List<Profile> findByFnameIgnoreCase(String name);

}
